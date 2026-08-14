<?php

namespace App\Services;

use App\Models\AccessConfig;
use App\Models\Client;
use App\Models\HonorariumSetting;
use App\Models\OccupationType;
use App\Models\Setting;
use App\Models\StaffProfile;
use App\Models\User;
use App\Support\PasswordGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creation complete d'un client exploitable.
 *
 * Un client n'est pas une simple ligne en base: il lui faut un compte
 * administrateur, un jeton d'API biometrique, des parametres de communication,
 * des regles d'honoraires et les referentiels de base. Cette classe regroupe
 * l'ensemble, de sorte que l'interface du super-admin et le seeder d'amorcage
 * produisent exactement le meme resultat.
 */
class ClientProvisioner
{
    /** Profils du personnel creees par defaut. */
    private const PROFILES = ['Professeur', 'Docteur', 'Infirmier', 'Aide-soignant'];

    /** Types d'occupation crees par defaut. */
    private const OCCUPATION_TYPES = [
        ['name' => 'Jour', 'code' => 'JOUR', 'start_time' => '07:00', 'end_time' => '19:00',
         'applies_to_weekend' => false, 'applies_to_holiday' => false],
        ['name' => 'Nuit', 'code' => 'NUIT', 'start_time' => '19:00', 'end_time' => '07:00',
         'applies_to_weekend' => false, 'applies_to_holiday' => false],
        ['name' => 'Week-end', 'code' => 'WEEKEND', 'start_time' => null, 'end_time' => null,
         'applies_to_weekend' => true, 'applies_to_holiday' => false],
        ['name' => 'Jour férié', 'code' => 'FERIE', 'start_time' => null, 'end_time' => null,
         'applies_to_weekend' => false, 'applies_to_holiday' => true],
    ];

    /**
     * Cree un client et tout ce qui lui est necessaire.
     *
     * @param array{
     *   raison_sociale: string, sigle?: ?string, rccm: string, ifu?: ?string,
     *   directeur?: ?string, email: string, telephone?: ?string,
     *   adresse?: ?string, ville?: ?string, country?: ?string,
     *   login_email: string, password?: ?string,
     *   api_token?: ?string, api_login?: ?string, api_password?: ?string
     * } $data
     *
     * @return array{client: Client, user: User, password: string, generated: bool}
     */
    public function create(array $data): array
    {
        $this->assertUnique($data);

        $generated = empty($data['password']);
        $password = $generated ? PasswordGenerator::make() : $data['password'];

        return DB::transaction(function () use ($data, $password, $generated) {
            $user = User::create([
                'name' => $data['raison_sociale'],
                'email' => $data['login_email'],
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]);

            $user->assignRole('client');
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $client = Client::create([
                'user_id' => $user->id,
                'raison_sociale' => $data['raison_sociale'],
                'sigle' => $data['sigle'] ?? null,
                'rccm' => $data['rccm'],
                'ifu' => $data['ifu'] ?? null,
                'directeur' => $data['directeur'] ?? null,
                'email' => $data['email'],
                'telephone' => $data['telephone'] ?? null,
                'adresse' => $data['adresse'] ?? null,
                'ville' => $data['ville'] ?? null,
                'country' => $data['country'] ?? null,
                'is_active' => true,
            ]);

            // Jeton de l'API biométrique. `login` est unique et `password` non
            // nul au niveau du schéma: on renseigne des valeurs de repli.
            if (!empty($data['api_token'])) {
                // forceFill : `login` et `password` ne figurent pas dans le
                // $fillable du modèle, alors que le schéma les exige.
                (new AccessConfig())->forceFill([
                    'client_id' => $client->id,
                    'login' => !empty($data['api_login']) ? $data['api_login'] : 'api-' . $client->id,
                    'password' => $data['api_password'] ?? '',
                    'general_token' => $data['api_token'],
                ])->save();
            }

            Setting::create([
                'client_id' => $client->id,
                'email' => $data['email'],
                'email_is_active' => true,
                'email_employees_is_active' => true,
                'sms_is_active' => false,
                'sms_credit' => 0,
            ]);

            // Règles d'honoraires aux valeurs du cahier des charges.
            HonorariumSetting::forClient($client->id);

            $this->seedReferentials($client);

            Log::info("Client créé : {$data['raison_sociale']} (#{$client->id}) par l'utilisateur #" . (auth()->id() ?? 0));

            return [
                'client' => $client,
                'user' => $user,
                'password' => $password,
                'generated' => $generated,
            ];
        });
    }

    /**
     * Unicite de la raison sociale et du RCCM.
     *
     * Ces colonnes sont chiffrees: chaque enregistrement produit un texte
     * different, un index unique en base ne detecterait donc jamais de
     * collision. La verification se fait ici, sur les valeurs dechiffrees.
     * Le volume de clients rend ce parcours negligeable.
     */
    private function assertUnique(array $data): void
    {
        $erreurs = [];

        foreach (Client::all() as $existant) {
            if (mb_strtolower(trim($existant->raison_sociale ?? '')) === mb_strtolower(trim($data['raison_sociale']))) {
                $erreurs['raison_sociale'] = 'Un client porte déjà cette raison sociale.';
            }

            if (!empty($data['rccm']) && trim((string) $existant->rccm) === trim($data['rccm'])) {
                $erreurs['rccm'] = 'Ce RCCM est déjà enregistré.';
            }
        }

        if ($erreurs) {
            throw ValidationException::withMessages($erreurs);
        }
    }

    /** Profils et types d'occupation, consommes par les taux et les postes. */
    private function seedReferentials(Client $client): void
    {
        foreach (self::PROFILES as $name) {
            StaffProfile::firstOrCreate(
                ['client_id' => $client->id, 'name' => $name],
                ['is_active' => true]
            );
        }

        foreach (self::OCCUPATION_TYPES as $type) {
            OccupationType::firstOrCreate(
                ['client_id' => $client->id, 'code' => $type['code']],
                $type + ['is_active' => true]
            );
        }
    }
}
