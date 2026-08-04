# Planification des envois — VPS Ubuntu

Mise en place du cron et du worker de file sur un serveur Ubuntu.

---

## Installation rapide

Depuis la racine de l'application sur le VPS :

```bash
sudo bash deploy/install-vps.sh /var/www/checktime www-data
```

Les deux arguments sont le **chemin de l'application** et l'**utilisateur**
sous lequel elle tourne. Adaptez-les : `www-data` sur Nginx/Apache par défaut.

Le script installe l'entrée cron, le service systemd, la rotation des
journaux, puis vérifie que l'ensemble répond. Il est idempotent — le relancer
après un déploiement ne crée pas de doublon.

**Une action manuelle reste nécessaire** — le script vous la rappellera :

```bash
echo "QUEUE_WORKER_VIA_SCHEDULER=false" >> /var/www/checktime/.env
cd /var/www/checktime && php artisan config:clear
```

La raison est expliquée plus bas ; ne la sautez pas.

---

## Ce que le script met en place

### 1. L'ordonnanceur Laravel — une seule ligne de cron

```cron
* * * * * cd /var/www/checktime && php artisan schedule:run >> /var/log/checktime/scheduler.log 2>&1
```

C'est **la seule entrée cron nécessaire**, quel que soit le nombre de tâches.
Laravel décide lui-même, à chaque minute, lesquelles doivent s'exécuter. Vous
n'aurez jamais à toucher au crontab en ajoutant un rapport : tout se déclare
dans `app/Console/Kernel.php`.

### 2. Le worker de file — un service systemd

```
/etc/systemd/system/checktime-queue.service
```

Il maintient **un** processus `queue:work` en permanence, redémarré
automatiquement en cas d'arrêt.

### 3. La rotation des journaux

`/etc/logrotate.d/checktime` — huit semaines conservées, compressées.

---

## Le point à ne pas manquer : un seul worker

`QUEUE_WORKER_VIA_SCHEDULER=false` n'est pas un détail de confort.

L'application planifiait jusqu'ici un worker éphémère chaque minute — solution
d'hébergement mutualisé, où l'on ne peut pas maintenir un processus. Avec le
service systemd, ce worker planifié en lancerait un **second**.

Or **l'espacement des envois Mailtrap est maintenu en mémoire, par processus**.
Deux workers concurrents contournent cette protection et déclenchent des rejets
`Too many emails per second` — vos fiches d'honoraires partiraient en partie.

Vérification :

```bash
cd /var/www/checktime && php artisan schedule:list | grep queue:work
```

La commande ne doit **rien afficher**. Si `queue:work` y figure encore, la
variable n'est pas prise en compte : vérifiez le `.env` puis `config:clear`.

---

## Vérifier que tout fonctionne

```bash
# 1. Le cron est en place
crontab -u www-data -l

# 2. L'ordonnanceur répond — impératif
cd /var/www/checktime && php artisan schedule:list
```

> Si `schedule:list` **lève une erreur**, aucune tâche ne s'exécutera : une
> exception dans `Console/Kernel.php` interrompt l'enregistrement avant même la
> première tâche. La panne est totale et silencieuse — le cron tourne, mais rien
> ne part. Ce défaut existait dans ce projet ; il est corrigé, mais contrôlez-le
> après chaque modification du Kernel.

```bash
# 3. Le worker tourne
sudo systemctl status checktime-queue

# 4. Le cron s'exécute réellement (patientez deux minutes)
tail -f /var/log/checktime/scheduler.log

# 5. Essai sans rien envoyer
cd /var/www/checktime && php artisan honoraires:send-monthly-fiche --dry-run

# 6. Essai réel sur un seul client
php artisan honoraires:send-monthly-fiche --client=12
sudo journalctl -u checktime-queue -f      # le worker traite la file
```

---

## Le calendrier des envois

| Heure | Commande | Destinataires |
|---|---|---|
| Dimanche 10h00 | `honoraires:send-weekly-planning` | Chaque membre du personnel |
| Dimanche 09h00 | `honoraires:send-weekly-presence` | Chaque membre du personnel |
| 1er du mois 09h00 | `honoraires:send-monthly-fiche` | Chaque membre du personnel |
| 1er du mois 10h00 | `honoraires:send-monthly-director` | Le Directeur |
| Samedi 09h00 | `attendance:send-weekly-reports` | Chaque employé |
| Le 31 à 09h00 | `reports:send-monthly-rh` | Service RH |

### Fuseaux horaires

Les commandes d'honoraires sont planifiées en **`Africa/Porto-Novo`** (UTC+1),
les commandes héritées en **`Africa/Casablanca`**. Cette divergence est
antérieure à la mise à jour et reste à arbitrer.

Le fuseau du serveur n'a pas d'incidence : Laravel convertit lui-même. Pour
lever toute ambiguïté sur le VPS :

```bash
sudo timedatectl set-timezone Africa/Porto-Novo
```

> Le 31 de `reports:send-monthly-rh` ne se produit pas tous les mois : cette
> tâche ne partira pas en février, avril, juin, septembre ni novembre. Défaut
> antérieur, signalé pour mémoire.

---

## Exploitation courante

```bash
# État du worker
sudo systemctl status checktime-queue
sudo systemctl restart checktime-queue

# Journaux
sudo journalctl -u checktime-queue -f         # worker, en direct
tail -f /var/log/checktime/scheduler.log      # ordonnanceur
tail -f /var/www/checktime/storage/logs/laravel.log

# File d'attente
cd /var/www/checktime
php artisan queue:failed                      # envois abandonnés
php artisan queue:retry all                   # les rejouer
php artisan queue:failed --help
```

### Après un déploiement

Le worker garde le code en mémoire : il faut le recharger.

```bash
cd /var/www/checktime
php artisan config:clear && php artisan route:clear && php artisan view:clear
sudo systemctl restart checktime-queue
```

À défaut, le service se relance de lui-même toutes les heures
(`--max-time=3600`), mais mieux vaut ne pas attendre.

---

## Si les courriels ne partent pas

Déroulez dans cet ordre, du plus fréquent au plus rare.

**1. L'ordonnanceur se déclenche-t-il ?**

```bash
tail -20 /var/log/checktime/scheduler.log
```

Fichier vide ou absent → le cron ne tourne pas. Vérifiez `crontab -u www-data -l`
et `systemctl status cron`.

**2. Le Kernel est-il sain ?**

```bash
cd /var/www/checktime && php artisan schedule:list
```

Une erreur ici bloque **tout**.

**3. Les messages sont-ils mis en file ?**

```bash
php artisan honoraires:send-monthly-fiche --dry-run --client=12
```

`Simulés : 0` signale un problème de données, pas d'envoi : aucun employé actif
avec adresse valide, ou notifications désactivées dans les paramètres du client.

**4. Le worker consomme-t-il la file ?**

```bash
php artisan tinker --execute="echo DB::table('jobs')->count();"
```

Un nombre qui stagne → worker arrêté. `systemctl status checktime-queue`.

**5. Mailtrap accepte-t-il ?**

```bash
php artisan queue:failed
tail -50 storage/logs/laravel.log | grep -i mailtrap
```

Voir `MAILTRAP_ENVOI_RAPPORTS.md` §12 pour l'interprétation des erreurs.

---

## Installation manuelle

Si vous préférez ne pas exécuter le script.

```bash
# 1. Journaux
sudo mkdir -p /var/log/checktime
sudo chown www-data:www-data /var/log/checktime

# 2. Cron
sudo crontab -u www-data -e
# ajouter :
* * * * * cd /var/www/checktime && php artisan schedule:run >> /var/log/checktime/scheduler.log 2>&1

# 3. Worker
sudo cp deploy/checktime-queue.service /etc/systemd/system/
sudo nano /etc/systemd/system/checktime-queue.service    # adapter les chemins
sudo systemctl daemon-reload
sudo systemctl enable --now checktime-queue

# 4. Indispensable
echo "QUEUE_WORKER_VIA_SCHEDULER=false" >> /var/www/checktime/.env
cd /var/www/checktime && php artisan config:clear
```

---

## Notes

**`php` doit être dans le PATH du cron.** Le cron a un environnement réduit. En
cas de doute, mettez le chemin complet — `which php` vous le donne, souvent
`/usr/bin/php`.

**Le worker tourne sous le même utilisateur que l'application.** Sinon les
fichiers créés dans `storage/` — notamment les pièces jointes en attente —
seront illisibles par le serveur web.

**Un seul worker, volontairement.** Ne multipliez pas les processus pour aller
plus vite : cela casserait l'espacement des envois. Si le volume l'exige un
jour, passez par le limiteur de Laravel (`RateLimited`) plutôt que par
`--workers`.
