# Envoi de rapports par courriel avec Mailtrap — Laravel

Guide réutilisable, tiré de la mise en place sur Checktime Hopital. Il décrit une
architecture d'envoi de rapports périodiques (commandes Artisan planifiées, un
message par destinataire, avec pièce jointe PDF).

Testé sur **Laravel 9 / PHP 8** ; l'essentiel vaut pour Laravel 10 et 11.

---

## 1. Le principe directeur

> **Mailtrap est branché comme *transport* Laravel, pas comme service parallèle.**

C'est la décision structurante. Deux approches s'offraient :

| Approche | Conséquence |
|---|---|
| Un service `MailtrapService` appelé partout | Il faut modifier **chaque** point d'envoi, et les futurs aussi |
| Un **transport** enregistré dans Laravel | `MAIL_MAILER=mailtrap` suffit ; tout `Mail::to()` existant passe par Mailtrap **sans une ligne modifiée** |

La seconde a permis de basculer 7 commandes d'envoi existantes sans les toucher.
Gardez un service en parallèle uniquement pour ce que le transport ne couvre
pas : diagnostic, vérification de domaine, envoi ponctuel hors Mailable.

```
Commande Artisan
   └─> dispatch(Job)              ← file d'attente
         └─> Mail::to()->send()
               └─> MailtrapTransport   ← transport Symfony
                     └─> MailtrapService  ← client HTTP (throttle + retry)
                           └─> API Mailtrap
```

---

## 2. Configuration

### `.env`

```dotenv
MAIL_MAILER=mailtrap

MAILTRAP_API_TOKEN=votre_jeton
MAILTRAP_TRANSPORT=send          # 'send' = envoi réel, 'sandbox' = boîte de test
MAILTRAP_INBOX_ID=0000000        # requis en mode sandbox uniquement
MAILTRAP_ACCOUNT_ID=0000000
MAILTRAP_FROM_ADDRESS=noreply@votre-domaine.tld
MAILTRAP_FROM_NAME="Nom affiché"

# Débit : voir §6
MAILTRAP_MIN_INTERVAL_MS=1200
MAILTRAP_MAX_RETRIES=3

QUEUE_CONNECTION=database
```

> **Attention aux doublons.** Si `MAIL_MAILER` existe déjà plus haut dans le
> fichier, Laravel retient la **dernière** occurrence. Commentez l'ancienne
> plutôt que d'en ajouter une seconde.

### `config/services.php`

```php
'mailtrap' => [
    'token'           => env('MAILTRAP_API_TOKEN'),
    'transport'       => env('MAILTRAP_TRANSPORT', 'sandbox'),
    'inbox_id'        => env('MAILTRAP_INBOX_ID'),
    'account_id'      => env('MAILTRAP_ACCOUNT_ID'),
    'timeout'         => env('MAILTRAP_TIMEOUT', 30),
    'min_interval_ms' => env('MAILTRAP_MIN_INTERVAL_MS', 1200),
    'max_retries'     => env('MAILTRAP_MAX_RETRIES', 3),
    'from' => [
        'address' => env('MAILTRAP_FROM_ADDRESS', env('MAIL_FROM_ADDRESS')),
        'name'    => env('MAILTRAP_FROM_NAME', env('MAIL_FROM_NAME')),
    ],
],
```

### `config/mail.php`

```php
'mailers' => [
    'mailtrap' => ['transport' => 'mailtrap'],
    // … les autres mailers
],
```

---

## 3. Les points d'entrée de l'API

| Mode | URL | Usage |
|---|---|---|
| `send` | `https://send.api.mailtrap.io/api/send` | Envoi réel. Exige un domaine vérifié. |
| `sandbox` | `https://sandbox.api.mailtrap.io/api/send/{inbox_id}` | Capture dans une boîte de test, **rien n'est délivré**. |
| Administration | `https://mailtrap.io/api/accounts[/…]` | Comptes, boîtes, domaines. |

Authentification : en-tête **`Api-Token: <jeton>`** (`Authorization: Bearer` fonctionne aussi).

### Corps de la requête

```json
{
  "from":    { "email": "noreply@domaine.tld", "name": "Expéditeur" },
  "to":      [ { "email": "destinataire@exemple.tld", "name": "Nom" } ],
  "subject": "Objet",
  "html":    "<p>Corps HTML</p>",
  "text":    "Corps texte",
  "attachments": [
    {
      "filename":    "fiche.pdf",
      "content":     "<contenu encodé en base64>",
      "type":        "application/pdf",
      "disposition": "attachment"
    }
  ]
}
```

Réponse en succès : `{"success": true, "message_ids": ["…"]}`.

---

## 4. Le client HTTP

Points essentiels : **espacement des appels**, **réessai sur limite de débit**,
et remontée du motif d'erreur (Mailtrap le met dans `errors`, bien plus parlant
que le code HTTP).

```php
class MailtrapService
{
    /** Instant du dernier envoi, partagé par le processus. */
    private static ?float $lastSentAt = null;

    public function send(array $message): array
    {
        $payload = array_filter([
            'from'        => $message['from'] ?? $this->defaultFrom(),
            'to'          => $message['to'],
            'subject'     => $message['subject'],
            'html'        => $message['html'] ?? null,
            'text'        => $message['text'] ?? null,
            'attachments' => $message['attachments'] ?? null,
        ], fn ($v) => $v !== null && $v !== []);

        $maxAttempts = max(1, (int) ($this->config['max_retries'] ?? 3));
        $attempt = 0;

        while (true) {
            $attempt++;
            $this->throttle();

            $response = $this->client()->post($this->sendUrl(), $payload);
            self::$lastSentAt = microtime(true);
            $body = $response->json() ?? [];

            if ($response->successful()) {
                return [
                    'success'     => (bool) ($body['success'] ?? true),
                    'message_ids' => $body['message_ids'] ?? [],
                    'status'      => $response->status(),
                ];
            }

            $reason = implode(' ; ', (array) ($body['errors'] ?? ['erreur inconnue']));

            // La limite de débit est transitoire : on patiente et on réessaie.
            if ($this->isRateLimited($response->status(), $reason) && $attempt < $maxAttempts) {
                sleep(min(30, 2 ** $attempt));   // 2s, 4s, 8s… plafonné à 30s
                continue;
            }

            Log::error("Mailtrap : envoi refusé (HTTP {$response->status()}) — {$reason}");

            return ['success' => false, 'status' => $response->status(), 'error' => $reason];
        }
    }

    /** Respecte un intervalle minimal entre deux appels. */
    private function throttle(): void
    {
        $interval = (int) ($this->config['min_interval_ms'] ?? 0);

        if ($interval <= 0 || self::$lastSentAt === null) {
            return;
        }

        $elapsed = (microtime(true) - self::$lastSentAt) * 1000;

        if ($elapsed < $interval) {
            usleep((int) (($interval - $elapsed) * 1000));
        }
    }

    private function isRateLimited(int $status, string $reason): bool
    {
        return $status === 429 || stripos($reason, 'too many emails') !== false;
    }

    private function client(): PendingRequest
    {
        return Http::withHeaders([
            'Api-Token'    => $this->config['token'],
            'Accept'       => 'application/json',
            'Content-Type' => 'application/json',
        ])->timeout($this->config['timeout'] ?? 30);
    }
}
```

> Le compteur `$lastSentAt` est **statique** : il vaut pour la durée du
> processus. Un worker de file traitant les jobs en séquence est donc espacé
> naturellement. Plusieurs workers en parallèle contourneraient la protection —
> voir §6.

---

## 5. Le transport Symfony

Il traduit un message Symfony en charge utile Mailtrap. La conversion des
pièces jointes en base64 se fait ici.

```php
class MailtrapTransport extends AbstractTransport
{
    public function __construct(private MailtrapService $mailtrap)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $result = $this->mailtrap->send(array_filter([
            'from'        => $this->address($email->getFrom()[0] ?? null),
            'to'          => $this->addresses($email->getTo()),
            'cc'          => $this->addresses($email->getCc()),
            'bcc'         => $this->addresses($email->getBcc()),
            'subject'     => $email->getSubject() ?? '',
            'html'        => $email->getHtmlBody(),
            'text'        => $email->getTextBody(),
            'attachments' => $this->attachments($email),
        ], fn ($v) => $v !== null && $v !== []));

        if (!($result['success'] ?? false)) {
            throw new \RuntimeException('Mailtrap a refusé le message : ' . ($result['error'] ?? '?'));
        }

        if (!empty($result['message_ids'][0])) {
            $message->setMessageId($result['message_ids'][0]);
        }
    }

    private function attachments(Email $email): array
    {
        $out = [];

        foreach ($email->getAttachments() as $a) {
            $headers = $a->getPreparedHeaders();

            $out[] = [
                'filename'    => $headers->getHeaderParameter('Content-Disposition', 'filename') ?: 'piece-jointe',
                'content'     => base64_encode($a->getBody()),
                'type'        => $a->getMediaType() . '/' . $a->getMediaSubtype(),
                'disposition' => $headers->getHeaderBody('Content-Disposition') ?: 'attachment',
            ];
        }

        return $out;
    }

    public function __toString(): string
    {
        return 'mailtrap://' . $this->mailtrap->transport();
    }
}
```

---

## 6. Enregistrement du transport — le piège principal

```php
class MailtrapServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MailtrapService::class, fn () => MailtrapService::make());

        // ⚠ Mail::extend() s'enregistre sur l'instance COURANTE du gestionnaire.
        // Si celle-ci est reconstruite — worker de file, tests, changement de
        // configuration à chaud — le transport disparaît et Laravel lève
        // « Unsupported mail transport [mailtrap] ».
        // resolving() rejoue l'enregistrement sur chaque gestionnaire créé.
        $this->app->resolving('mail.manager', function ($manager) {
            $manager->extend('mailtrap', fn (array $config = []) =>
                new MailtrapTransport($this->app->make(MailtrapService::class)));
        });
    }

    public function boot(): void
    {
        // Couvre le cas où le gestionnaire a été résolu avant ce fournisseur.
        if ($this->app->resolved('mail.manager')) {
            Mail::extend('mailtrap', fn (array $config = []) =>
                new MailtrapTransport($this->app->make(MailtrapService::class)));
        }
    }
}
```

À déclarer dans `config/app.php`, section `providers`.

**Ce piège est coûteux** : tout fonctionne en développement, puis échoue en
production dès qu'un worker traite un envoi. Il ne se manifeste jamais dans un
test synchrone.

---

## 7. Mise en file d'attente

Une commande qui boucle sur 40 destinataires ne doit pas envoyer en ligne : une
coupure réseau au 12ᵉ message perd les 28 suivants.

### Le job

```php
class SendReportMail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120];
    public int $timeout = 120;

    public function __construct(
        public ?int $clientId,
        public string $recipient,
        public string $subject,
        public string $bodyView,
        public array $bodyData,
        public ?string $attachmentPath = null,   // chemin sur le disque
        public ?string $attachmentName = null
    ) {}

    public function handle(): void
    {
        $content = $this->attachmentPath && Storage::exists($this->attachmentPath)
            ? Storage::get($this->attachmentPath)
            : null;

        Mail::to($this->recipient)->send(new ReportMail(
            $this->subject, $this->bodyView, $this->bodyData,
            $content, $content ? $this->attachmentName : null
        ));

        EmailLog::create([
            'client_id' => $this->clientId,
            'receiver'  => $this->recipient,
            'subject'   => $this->subject,
            'sent_at'   => now(),
        ]);

        $this->discardAttachment();   // seulement après succès
    }

    public function failed(Throwable $e): void
    {
        Log::error("Envoi définitivement échoué vers {$this->recipient} : " . $e->getMessage());
        $this->discardAttachment();
    }

    private function discardAttachment(): void
    {
        if ($this->attachmentPath && Storage::exists($this->attachmentPath)) {
            Storage::delete($this->attachmentPath);
        }
    }
}
```

### ⚠ Les pièces jointes ne vont **pas** dans la charge utile du job

Un PDF généré par DomPDF avec polices embarquées pèse facilement **900 Ko**.
Quarante d'entre eux sérialisés dans la table `jobs`, c'est **40 Mo par
campagne**, et un risque de dépassement de la taille de colonne.

Écrivez le fichier sur disque au moment de la mise en file, ne transmettez que
son chemin, supprimez-le après l'envoi abouti :

```php
$path = 'mail-attachments/' . Str::uuid() . '.pdf';
Storage::put($path, $pdfBytes);

SendReportMail::dispatch($clientId, $email, $subject, $view, $data, $path, 'fiche.pdf');
```

Prévoyez une purge périodique des orphelins : un worker interrompu brutalement
laisse des fichiers derrière lui.

### Mailables existants

Pour du code déjà en place, inutile de tout réécrire : ajouter `ShouldQueue` au
Mailable suffit, Laravel met alors `Mail::to()->send()` en file automatiquement.

```php
class WeeklyReport extends Mailable implements ShouldQueue
```

Attention toutefois : les propriétés du Mailable sont sérialisées. `SerializesModels`
ne gère proprement que les modèles en propriété **de premier niveau** ; des modèles
Eloquent imbriqués dans un tableau sont sérialisés intégralement — plus lourd, et
susceptible de porter des données périmées. Préférez transmettre des identifiants
et recharger dans le job.

---

## 8. Le patron de commande

Un socle abstrait mutualise ce qui se répète : boucle sur les clients, respect
des interrupteurs de notification, filtrage des adresses invalides,
journalisation, simulation.

```php
abstract class ReportMailCommand extends Command
{
    protected int $sent = 0, $skipped = 0, $errors = 0;

    abstract protected function handleClient(Client $client): void;

    public function handle(): int
    {
        // ⚠ Artisan réutilise la MÊME instance de commande d'un appel à
        // l'autre dans un même processus : sans remise à zéro, les compteurs
        // s'additionnent et le code de sortie reflète une exécution passée.
        $this->sent = $this->skipped = $this->errors = 0;

        foreach ($this->clients() as $client) {
            if (!$this->notificationsEnabled($client)) {
                $this->skipped++;
                continue;
            }

            try {
                $this->handleClient($client);
            } catch (\Throwable $e) {
                $this->errors++;
                Log::error("[{$this->signature}] client {$client->id} : " . $e->getMessage());
            }
        }

        $verbe = $this->option('dry-run') ? 'Simulés' : 'Mis en file';
        $this->info("{$verbe} : {$this->sent} | Ignorés : {$this->skipped} | Erreurs : {$this->errors}");

        return $this->errors > 0 ? self::FAILURE : self::SUCCESS;
    }
}
```

### Options indispensables

| Option | Rôle |
|---|---|
| `--dry-run` | Tout calculer et journaliser, **sans rien envoyer** |
| `--client=ID` | Restreindre à un client, pour tester sans arroser |
| `--period=`, `--week=` | Rejouer une période passée sans attendre l'échéance |

`--dry-run` est celle qui sert le plus : elle permet de valider le ciblage et le
contenu avant tout envoi réel.

### Planification

```php
$schedule->command('rapports:hebdo')
    ->weeklyOn(Schedule::SUNDAY, '10:00')
    ->timezone('Africa/Porto-Novo')
    ->withoutOverlapping();
```

Et le worker :

```php
$schedule->command('queue:work --stop-when-empty')->everyMinute()->withoutOverlapping();
```

> Vérifiez que `php artisan schedule:run` est bien appelé chaque minute par le
> planificateur système. Vérifiez aussi que `schedule:list` **ne lève pas
> d'erreur** : une classe non importée dans `Console\Kernel` fait planter tout
> l'ordonnanceur avant l'enregistrement de la moindre tâche — panne silencieuse
> et totale.

---

## 9. Prérequis Mailtrap pour l'envoi réel

L'envoi en production échoue tant que ces trois conditions ne sont pas réunies.

### a) Enregistrements DNS

Quatre entrées à créer chez l'hébergeur qui **sert réellement la zone** (celui
des serveurs de noms délégués, pas nécessairement le registraire) :

| Type | Nom | Valeur |
|---|---|---|
| CNAME | `mt24` | `smtp.mailtrap.live` |
| CNAME | `rwmt1._domainkey` | `rwmt1.dkim.smtp.mailtrap.live` |
| CNAME | `rwmt2._domainkey` | `rwmt2.dkim.smtp.mailtrap.live` |
| CNAME | `mt-link` | `t.mailtrap.live` |

**Erreurs fréquentes**, toutes rencontrées :

- **Colonnes inversées** : mettre la valeur cible dans le champ *Name* et le
  préfixe dans le champ *Record*. cPanel accepte sans broncher et fabrique
  `smtp.mailtrap.live.votredomaine.tld`.
- **Nom complet dans le champ *Name*** : saisir `mt24` et non
  `mt24.votredomaine.tld` — le panneau ajoute le domaine lui-même.
- **Mauvaise zone** : éditer chez le registraire alors que les NS pointent
  ailleurs. Vérifiez d'abord : `Resolve-DnsName -Name domaine.tld -Type NS`.

Contrôle décisif, qui contourne tout cache et tout délai de propagation :

```powershell
Resolve-DnsName -Name mt24.votredomaine.tld -Type CNAME -Server <serveur_autoritaire>
```

Une réponse **NXDOMAIN** signifie que l'enregistrement n'existe pas dans la
zone — inutile d'attendre la propagation, il n'y a rien à propager.

> Ne vous fiez pas au numéro de série SOA pour détecter une modification :
> certains hébergeurs ne l'incrémentent pas.

### b) Vérification du domaine

Les enregistrements peuvent être tous au vert (`5/5 pass`) alors que le domaine
reste refusé. Deux états distincts :

```json
{ "dns_records": [ … "pass" … ], "dns_verified": false }
```

Il faut cliquer **Verify** dans l'interface Mailtrap : aucun point d'entrée API
ne le déclenche (`/verify` renvoie 404).

### c) Conformité

Un troisième blocage peut apparaître ensuite :

```json
{ "compliance_status": "missing_company_info" }
```

> *Domain is under compliance review.*

Il faut renseigner les informations de société dans l'interface.

### Diagnostic

```bash
# Le jeton est-il valide, et à quel compte appartient-il ?
curl -H "Api-Token: $TOKEN" https://mailtrap.io/api/accounts

# État du domaine
curl -H "Api-Token: $TOKEN" \
  https://mailtrap.io/api/accounts/$ACCOUNT/sending_domains
```

> Un jeton est lié à **un compte**. Changer de jeton peut changer de compte, et
> rendre caducs `MAILTRAP_ACCOUNT_ID` et `MAILTRAP_INBOX_ID`. Vérifiez-les à
> chaque rotation.

---

## 10. Limites de débit

Les deux API n'ont **pas** les mêmes limites, ce qui égare facilement.

| API | Mesure à 1,2 s d'intervalle |
|---|---|
| `send.api` (envoi réel) | 3/3 acceptés |
| `sandbox.api` (plan gratuit) | 1 sur 2 rejeté, même à 4 s |

Le message d'erreur pointe d'ailleurs vers `plans/testing` : la limite stricte
est celle de la **boîte de test**, pas de l'envoi réel. Ne dimensionnez pas
votre cadence de production sur une mesure faite en sandbox.

À retenir : **une tentative rejetée consomme elle aussi du quota**. Réessayer
trop vite aggrave la situation — d'où l'attente croissante plutôt qu'une boucle
serrée.

Avec plusieurs workers en parallèle, le garde-fou statique du §4 ne suffit plus.
Utilisez alors le limiteur de Laravel :

```php
public function middleware(): array
{
    return [new RateLimited('mailtrap')];
}
```

---

## 11. Tester

### Simulation, sans rien envoyer

```bash
php artisan rapports:hebdo --dry-run --client=12
```

### Sandbox

`MAILTRAP_TRANSPORT=sandbox` : les messages sont capturés, consultables par API.

```bash
curl -H "Api-Token: $TOKEN" \
  "https://mailtrap.io/api/accounts/$ACC/inboxes/$INBOX/messages"

# Les pièces jointes ne figurent pas dans le listing : endpoint dédié.
curl -H "Api-Token: $TOKEN" \
  "https://mailtrap.io/api/accounts/$ACC/inboxes/$INBOX/messages/$MSG/attachments"
```

> Le champ `attachments_count` du listing est calculé en différé et affiche
> souvent `0` à tort. Interrogez l'endpoint dédié pour conclure.

### Vérifier le contenu rendu dans les tests

`Mail::fake()` **casse** `$mailable->render()` : la fausse instance n'implémente
pas cette méthode. Pour inspecter le corps HTML, utilisez le transport `array` :

```php
config(['mail.default' => 'array']);
app()->forgetInstance('mailer');
app()->forgetInstance('mail.manager');

// … envoi …

$messages = app('mailer')->getSymfonyTransport()->messages();
$html = $messages[0]->getOriginalMessage()->getHtmlBody();
```

### Test de bout en bout

Ce qu'il faut vérifier après une campagne :

```php
DB::table('jobs')->count();          // 0 = file vidée
DB::table('failed_jobs')->count();   // 0 = aucun abandon
count(Storage::files('mail-attachments'));  // 0 = pièces jointes nettoyées
EmailLog::count();                   // = nombre de destinataires
```

---

## 12. Récapitulatif des pièges

| Symptôme | Cause | Correctif |
|---|---|---|
| `Unsupported mail transport [mailtrap]` | `Mail::extend()` perdu à la reconstruction du gestionnaire | `resolving('mail.manager', …)` — §6 |
| Compteurs faux entre deux appels Artisan | Instance de commande réutilisée | Remise à zéro dans `handle()` — §8 |
| `Str::password() does not exist` | Méthode absente en Laravel 9 | Générateur maison |
| Table `jobs` qui enfle | PDF sérialisés dans la charge utile | Fichier sur disque — §7 |
| `Domain DNS records have not been verified` | DNS absents, ou `dns_verified: false` | §9 a et b |
| `Domain is under compliance review` | Informations de société manquantes | §9 c |
| `Too many emails per second` | Cadence, aggravée par les réessais | §4 et §10 |
| `MailFake::render()` inexistant | `Mail::fake()` ne rend pas les messages | Transport `array` — §11 |
| Envois planifiés jamais déclenchés | `Console\Kernel` lève une erreur avant l'enregistrement des tâches | `php artisan schedule:list` doit passer |

---

## 13. Ordre de mise en place

1. Créer le compte Mailtrap, récupérer le jeton, **noter l'`account_id`**.
2. Développer en `MAILTRAP_TRANSPORT=sandbox` — aucun risque d'envoi involontaire.
3. Écrire `MailtrapService`, `MailtrapTransport`, le fournisseur ; basculer
   `MAIL_MAILER=mailtrap`.
4. Vérifier qu'un envoi simple arrive dans la boîte de test, pièce jointe comprise.
5. Mettre en file : job dédié, pièces jointes sur disque.
6. Ajouter `--dry-run` et `--client=` aux commandes, planifier avec `withoutOverlapping()`.
7. **Ensuite seulement** : DNS, vérification du domaine, conformité, puis
   `MAILTRAP_TRANSPORT=send`.
8. Valider en réel sur **une** adresse avant d'ouvrir à l'ensemble des destinataires.

Le point 7 arrive en dernier volontairement : la vérification d'un domaine peut
prendre des heures, cela ne doit pas bloquer le développement.
