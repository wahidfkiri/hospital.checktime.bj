<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccessConfig;
use App\Models\Client;
use App\Models\DailyAttendance;
use App\Models\Device;
use App\Models\Employee;
use App\Models\HonorariumRun;
use App\Services\BiometricTokenTester;
use App\Services\ClientProvisioner;
use App\Support\CurrentClient;
use App\Support\PasswordGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * Espace du super-admin: pilotage multi-clients et selection du contexte
 * de travail.
 *
 * Une fois un client selectionne, le super-admin navigue dans les ecrans
 * existants exactement comme l'administrateur de ce client.
 */
class ClientAdminController extends Controller
{
    public function index()
    {
        $clients = Client::with('user')->orderBy('id')->get()->map(function (Client $client) {
            return [
                'model' => $client,
                'employees' => Employee::where('client_id', $client->id)->count(),
                'attendances' => DailyAttendance::where('client_id', $client->id)->count(),
                'last_run' => HonorariumRun::forClient($client->id)
                    ->orderByDesc('period_year')->orderByDesc('period_month')->first(),
            ];
        });

        return view('admin.clients.index', [
            'clients' => $clients,
            'selectedId' => session(CurrentClient::SESSION_KEY),
            'stats' => [
                'clients' => $clients->count(),
                'active' => $clients->filter(fn ($row) => $row['model']->is_active)->count(),
                'employees' => Employee::count(),
            ],
        ]);
    }

    /**
     * Crée un client et tout ce qui lui est nécessaire : compte
     * administrateur, jeton d'API, paramètres, référentiels.
     */
    public function store(Request $request, ClientProvisioner $provisioner, BiometricTokenTester $tester)
    {
        try {
            $validated = $request->validate([
                'raison_sociale' => 'required|string|max:255',
                'sigle' => 'nullable|string|max:50',
                'rccm' => 'required|string|max:255',
                'ifu' => 'nullable|string|max:255',
                'directeur' => 'nullable|string|max:255',
                'email' => 'required|email|max:255',
                'telephone' => 'nullable|string|max:20',
                'adresse' => 'nullable|string|max:500',
                'ville' => 'nullable|string|max:100',

                // Compte administrateur du client.
                'login_email' => 'required|email|max:255|unique:users,email',
                'password' => 'nullable|string|min:8|max:64|confirmed',

                // Accès à l'API biométrique.
                // `access_configs.login` et `general_token` portent des index
                // uniques globaux : sans ces contrôles, une valeur déjà prise
                // remonte en erreur 500 au lieu d'un message exploitable.
                'api_token' => 'nullable|string|max:255|unique:access_configs,general_token',
                'api_login' => 'nullable|string|max:255|unique:access_configs,login',
                'api_password' => 'nullable|string|max:255',
            ], [
                'api_token.unique' => 'Ce jeton API est déjà rattaché à un autre client.',
                'api_login.unique' => "Cet identifiant API est déjà utilisé par un autre client.",
                'login_email.unique' => 'Cette adresse de connexion est déjà utilisée par un autre compte.',
                'password.confirmed' => 'La confirmation ne correspond pas au mot de passe saisi.',
                'password.min' => 'Le mot de passe doit comporter au moins 8 caractères.',
            ]);

            /*
             * Meme controle qu'a la modification : un jeton refuse par le
             * serveur ne doit pas etre enregistre, faute de quoi le client est
             * cree avec un acces biometrique inerte et le probleme n'apparait
             * qu'a la premiere synchronisation.
             */
            if (!empty($validated['api_token'])) {
                $verification = $tester->test($validated['api_token']);

                if ($verification['status'] === BiometricTokenTester::INVALID) {
                    return response()->json([
                        'success' => false,
                        'token_status' => $verification['status'],
                        'errors' => ['api_token' => [$verification['message']]],
                    ], 422);
                }

                if ($verification['status'] === BiometricTokenTester::UNREACHABLE
                    && !$request->boolean('force_token')) {
                    return response()->json([
                        'success' => false,
                        'token_status' => $verification['status'],
                        'message' => $verification['message'],
                        'can_force' => true,
                    ], 409);
                }
            }

            $resultat = $provisioner->create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Client créé avec succès',
                'data' => [
                    'id' => $resultat['client']->id,
                    'raison_sociale' => $resultat['client']->raison_sociale,
                    'login_email' => $resultat['user']->email,
                    // Affiché une seule fois : jamais stocké en clair.
                    'password' => $resultat['password'],
                    'generated' => $resultat['generated'],
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Erreur création client : ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création : ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Verifie un jeton d'API biometrique aupres du serveur distant.
     *
     * Appele par le bouton « Tester » du formulaire, et de nouveau cote serveur
     * a l'enregistrement : sans ce second controle, il suffirait de tester un
     * jeton valide puis d'en saisir un autre avant de valider.
     */
    public function testToken(Request $request, BiometricTokenTester $tester)
    {
        $request->validate(['api_token' => 'required|string|max:255']);

        $resultat = $tester->test($request->input('api_token'));

        return response()->json([
            'success' => true,
            'status' => $resultat['status'],
            'valid' => $resultat['ok'],
            'message' => $resultat['message'],
            'details' => $resultat['details'],
        ]);
    }

    /** Donnees d'un client pour alimenter le formulaire de modification. */
    public function edit($id)
    {
        $client = Client::with('user')->find($id);

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client introuvable'], 404);
        }

        $acces = AccessConfig::where('client_id', $client->id)->first();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $client->id,
                'raison_sociale' => $client->raison_sociale,
                'sigle' => $client->sigle,
                'rccm' => $client->rccm,
                'ifu' => $client->ifu,
                'directeur' => $client->directeur,
                'email' => $client->email,
                'telephone' => $client->telephone,
                'adresse' => $client->adresse,
                'ville' => $client->ville,
                'login_email' => $client->user?->email,
                'has_user' => (bool) $client->user,
                // Le super-admin doit pouvoir relire le jeton pour le corriger ;
                // il y a de toute facon acces par la base.
                'api_token' => $acces?->general_token,
                'api_login' => $acces?->login,
            ],
        ]);
    }

    /**
     * Met a jour l'identite d'un client, son identifiant de connexion et son
     * jeton d'API.
     */
    public function update(Request $request, $id, BiometricTokenTester $tester)
    {
        $client = Client::with('user')->find($id);

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client introuvable'], 404);
        }

        try {
            $acces = AccessConfig::where('client_id', $client->id)->first();

            $validated = $request->validate([
                'raison_sociale' => 'required|string|max:255',
                'sigle' => 'nullable|string|max:50',
                'rccm' => 'required|string|max:255',
                'ifu' => 'nullable|string|max:255',
                'directeur' => 'nullable|string|max:255',
                'email' => 'required|email|max:255',
                'telephone' => 'nullable|string|max:20',
                'adresse' => 'nullable|string|max:500',
                'ville' => 'nullable|string|max:100',

                // Le compte du client peut ne pas exister (client historique).
                'login_email' => [
                    'nullable', 'email', 'max:255',
                    Rule::unique('users', 'email')->ignore($client->user?->id),
                ],

                // Index uniques globaux : on ignore la ligne du client courant.
                'api_token' => [
                    'nullable', 'string', 'max:255',
                    Rule::unique('access_configs', 'general_token')->ignore($acces?->id),
                ],
                'api_login' => [
                    'nullable', 'string', 'max:255',
                    Rule::unique('access_configs', 'login')->ignore($acces?->id),
                ],
                'api_password' => 'nullable|string|max:255',

                // Permet d'enregistrer malgre un serveur biometrique injoignable.
                'force_token' => 'nullable|boolean',
            ], [
                'api_token.unique' => 'Ce jeton API est déjà rattaché à un autre client.',
                'api_login.unique' => "Cet identifiant API est déjà utilisé par un autre client.",
                'login_email.unique' => 'Cette adresse de connexion est déjà utilisée par un autre compte.',
            ]);

            $this->assertUniqueIdentity($client, $validated);

            /*
             * Le jeton n'est verifie que s'il a change : reverifier a chaque
             * enregistrement rendrait toute correction d'adresse tributaire de
             * la disponibilite du serveur biometrique.
             */
            $nouveauJeton = trim((string) ($validated['api_token'] ?? ''));
            $jetonActuel = trim((string) ($acces->general_token ?? ''));
            $verification = null;

            if ($nouveauJeton !== '' && $nouveauJeton !== $jetonActuel) {
                $verification = $tester->test($nouveauJeton);

                if ($verification['status'] === BiometricTokenTester::INVALID) {
                    return response()->json([
                        'success' => false,
                        'token_status' => $verification['status'],
                        'errors' => ['api_token' => [$verification['message']]],
                    ], 422);
                }

                // Serveur injoignable : on ne peut ni valider ni invalider le
                // jeton. Le super-admin tranche, en connaissance de cause.
                if ($verification['status'] === BiometricTokenTester::UNREACHABLE
                    && !$request->boolean('force_token')) {
                    return response()->json([
                        'success' => false,
                        'token_status' => $verification['status'],
                        'message' => $verification['message'],
                        'can_force' => true,
                    ], 409);
                }
            }

            DB::transaction(function () use ($client, $validated, $acces, $nouveauJeton) {
                $client->update([
                    'raison_sociale' => $validated['raison_sociale'],
                    'sigle' => $validated['sigle'] ?? null,
                    'rccm' => $validated['rccm'],
                    'ifu' => $validated['ifu'] ?? null,
                    'directeur' => $validated['directeur'] ?? null,
                    'email' => $validated['email'],
                    'telephone' => $validated['telephone'] ?? null,
                    'adresse' => $validated['adresse'] ?? null,
                    'ville' => $validated['ville'] ?? null,
                ]);

                if ($client->user && !empty($validated['login_email'])) {
                    $client->user->update([
                        'name' => $validated['raison_sociale'],
                        'email' => $validated['login_email'],
                    ]);
                }

                if ($nouveauJeton !== '') {
                    // `login` et `password` sont exiges par le schema mais
                    // absents du $fillable du modele : d'ou le forceFill.
                    $ligne = $acces ?: new AccessConfig();
                    $ligne->forceFill([
                        'client_id' => $client->id,
                        'login' => !empty($validated['api_login'])
                            ? $validated['api_login']
                            : ($ligne->login ?: 'api-' . $client->id),
                        'password' => $validated['api_password'] ?? ($ligne->password ?? ''),
                        'general_token' => $nouveauJeton,
                    ])->save();
                } elseif ($acces && !empty($validated['api_login'])) {
                    $acces->forceFill(['login' => $validated['api_login']])->save();
                }
            });

            Log::info(sprintf(
                'Client #%d modifié par le super-admin #%d%s',
                $client->id,
                auth()->id(),
                $verification ? ' (jeton ' . $verification['status'] . ')' : ''
            ));

            return response()->json([
                'success' => true,
                'message' => 'Client mis à jour',
                'token_status' => $verification['status'] ?? null,
                'token_message' => $verification['message'] ?? null,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Erreur modification client : ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification : ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Ce que la suppression detruirait, presente avant confirmation.
     *
     * La suppression est irreversible et emporte l'historique de paie : le
     * super-admin doit voir le volume concerne avant de confirmer.
     */
    public function deletionImpact($id)
    {
        $client = Client::with('user')->find($id);

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client introuvable'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'raison_sociale' => $client->raison_sociale,
                'is_current' => session(CurrentClient::SESSION_KEY) == $client->id,
                'counts' => [
                    'employees' => Employee::where('client_id', $client->id)->count(),
                    'attendances' => DailyAttendance::where('client_id', $client->id)->count(),
                    'transactions' => DB::table('attendance_transactions')->where('client_id', $client->id)->count(),
                    'runs' => HonorariumRun::forClient($client->id)->count(),
                    'devices' => Device::where('client_id', $client->id)->count(),
                ],
                'login_email' => $client->user?->email,
            ],
        ]);
    }

    /**
     * Supprime definitivement un client.
     *
     * Le schema place ON DELETE CASCADE sur 34 des 36 tables portant
     * `client_id` ; `signataires` et `signataire_postes` n'ont aucune
     * contrainte et resteraient orphelines : elles sont retirees explicitement.
     */
    public function destroy(Request $request, $id)
    {
        $client = Client::with('user')->find($id);

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client introuvable'], 404);
        }

        // Supprimer le client dans lequel on travaille laisserait la session
        // pointer sur un identifiant disparu.
        if (session(CurrentClient::SESSION_KEY) == $client->id) {
            return response()->json([
                'success' => false,
                'message' => "Vous travaillez actuellement dans ce client : quittez son contexte avant de le supprimer.",
            ], 409);
        }

        // Confirmation par recopie du nom : une suppression irreversible ne doit
        // pas tenir a un seul clic.
        $saisi = trim((string) $request->input('confirmation'));

        if (mb_strtolower($saisi) !== mb_strtolower(trim((string) $client->raison_sociale))) {
            return response()->json([
                'success' => false,
                'message' => 'La confirmation ne correspond pas à la raison sociale du client.',
            ], 422);
        }

        try {
            $nom = $client->raison_sociale;
            $utilisateur = $client->user;

            DB::transaction(function () use ($client) {
                // Sans contrainte de cle etrangere, ces deux tables survivraient
                // a la suppression du client.
                DB::table('signataires')->where('client_id', $client->id)->delete();
                DB::table('signataire_postes')->where('client_id', $client->id)->delete();

                $client->delete();
            });

            // Hors transaction du client : `clients.user_id` reference `users`,
            // l'ordre importe.
            if ($utilisateur && !$utilisateur->hasRole('super-admin')) {
                $utilisateur->delete();
            }

            Log::warning(sprintf(
                'Client #%d (%s) supprimé définitivement par le super-admin #%d',
                $id,
                $nom,
                auth()->id()
            ));

            return response()->json(['success' => true, 'message' => "Client « {$nom} » supprimé."]);
        } catch (\Exception $e) {
            Log::error('Erreur suppression client : ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression : ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Raison sociale et RCCM restent uniques a la modification.
     *
     * Ces colonnes sont chiffrees : chaque enregistrement produit un texte
     * different, un index unique en base ne detecterait aucune collision. La
     * comparaison se fait donc ici, sur les valeurs dechiffrees.
     */
    private function assertUniqueIdentity(Client $client, array $data): void
    {
        $erreurs = [];

        foreach (Client::where('id', '!=', $client->id)->get() as $autre) {
            if (mb_strtolower(trim((string) $autre->raison_sociale)) === mb_strtolower(trim($data['raison_sociale']))) {
                $erreurs['raison_sociale'] = 'Un autre client porte déjà cette raison sociale.';
            }

            if (!empty($data['rccm']) && trim((string) $autre->rccm) === trim($data['rccm'])) {
                $erreurs['rccm'] = 'Ce RCCM est déjà enregistré pour un autre client.';
            }
        }

        if ($erreurs) {
            throw \Illuminate\Validation\ValidationException::withMessages($erreurs);
        }
    }

    /** Entre dans le contexte d'un client. */
    public function select(Request $request, $id)
    {
        $client = Client::find($id);

        if (!$client) {
            return back()->with('error', 'Client introuvable.');
        }

        if (!$client->is_active) {
            return back()->with('error', 'Ce client est désactivé : activez-le avant d\'y entrer.');
        }

        CurrentClient::select($client->id);

        return redirect()->route('dashboard')
            ->with('success', "Vous travaillez désormais dans « {$client->raison_sociale} ».");
    }

    /** Quitte le contexte client. */
    public function release()
    {
        CurrentClient::clear();

        return redirect()->route('admin.clients.index')
            ->with('success', 'Vous avez quitté le contexte client.');
    }

    /**
     * Change le mot de passe du compte administrateur d'un client.
     *
     * Le super-admin peut soit saisir un mot de passe, soit en faire générer
     * un. Dans les deux cas il est retourné une seule fois : rien n'est
     * conservé en clair.
     */
    public function resetPassword(Request $request, $id)
    {
        $client = Client::with('user')->find($id);

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client introuvable'], 404);
        }

        if (!$client->user) {
            return response()->json([
                'success' => false,
                'message' => 'Ce client n\'a aucun compte de connexion associé.',
            ], 409);
        }

        // Garde-fou : cette action vise les comptes clients, pas les pairs.
        if ($client->user->hasRole('super-admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Ce compte est un super-admin : son mot de passe ne se change pas ici.',
            ], 403);
        }

        try {
            $validated = $request->validate([
                'password' => 'nullable|string|min:8|max:64|confirmed',
            ], [
                'password.min' => 'Le mot de passe doit comporter au moins 8 caractères.',
                'password.confirmed' => 'La confirmation ne correspond pas au mot de passe saisi.',
            ]);

            $password = $validated['password'] ?? PasswordGenerator::make();

            $client->user->update(['password' => Hash::make($password)]);

            // Les sessions ouvertes avec l'ancien mot de passe deviennent
            // caduques si la protection de session est active.
            Log::warning(sprintf(
                'Mot de passe du client #%d (%s) réinitialisé par le super-admin #%d',
                $client->id,
                $client->user->email,
                auth()->id()
            ));

            return response()->json([
                'success' => true,
                'message' => 'Mot de passe modifié',
                'data' => [
                    'email' => $client->user->email,
                    // Affiché une seule fois : il n'est jamais stocké en clair.
                    'password' => $password,
                    'generated' => !isset($validated['password']),
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Erreur réinitialisation mot de passe client: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification : ' . $e->getMessage(),
            ], 500);
        }
    }

    /** Active ou désactive un client. */
    public function toggleStatus($id)
    {
        $client = Client::find($id);

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client introuvable'], 404);
        }

        $client->toggleStatus();

        // Ne pas laisser le super-admin dans un client qu'il vient de désactiver.
        if (!$client->is_active && session(CurrentClient::SESSION_KEY) == $client->id) {
            CurrentClient::clear();
        }

        return response()->json([
            'success' => true,
            'message' => $client->is_active ? 'Client activé' : 'Client désactivé',
            'is_active' => $client->is_active,
        ]);
    }
}
