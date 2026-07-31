<?php

namespace Database\Seeders;

use App\Models\AccessConfig;
use App\Models\Client;
use App\Models\HonorariumSetting;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

/**
 * Amorcage d'un client exploitable: compte utilisateur, fiche client,
 * jeton de l'API biometrique, parametres de communication et referentiels.
 *
 * Toutes les valeurs sensibles proviennent du fichier .env, jamais du depot:
 *
 *   BOOTSTRAP_CLIENT_NAME       Raison sociale
 *   BOOTSTRAP_CLIENT_SIGLE      Sigle
 *   BOOTSTRAP_CLIENT_RCCM       RCCM
 *   BOOTSTRAP_CLIENT_EMAIL      Adresse de la structure
 *   BOOTSTRAP_USER_NAME         Nom du compte
 *   BOOTSTRAP_USER_EMAIL        Identifiant de connexion
 *   BOOTSTRAP_USER_PASSWORD     Mot de passe initial
 *   CHECKTIME_API_TOKEN         Jeton de l'API biometrique
 *   CHECKTIME_API_LOGIN         Identifiant API (facultatif)
 *   CHECKTIME_API_PASSWORD      Mot de passe API (facultatif)
 *
 * Idempotent: relancable sans creer de doublon. Ne remplace jamais le mot de
 * passe d'un compte existant.
 */
class ClientBootstrapSeeder extends Seeder
{
    public function run(): void
    {
        $userEmail = env('BOOTSTRAP_USER_EMAIL');
        $password = env('BOOTSTRAP_USER_PASSWORD');
        $clientName = env('BOOTSTRAP_CLIENT_NAME');

        if (!$userEmail || !$clientName) {
            $this->command?->error(
                'BOOTSTRAP_USER_EMAIL et BOOTSTRAP_CLIENT_NAME doivent être définis dans .env.'
            );

            return;
        }

        // Rôle et permissions d'abord: le compte en dépend.
        $this->call(HonorairePermissionSeeder::class);

        $user = User::where('email', $userEmail)->first();

        if (!$user) {
            if (!$password) {
                $this->command?->error('BOOTSTRAP_USER_PASSWORD est requis pour créer le compte.');

                return;
            }

            $user = User::create([
                'name' => env('BOOTSTRAP_USER_NAME', $clientName),
                'email' => $userEmail,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]);

            $this->command?->info("Compte créé : {$userEmail}");
        } else {
            $this->command?->warn("Compte déjà présent : {$userEmail} (mot de passe inchangé)");
        }

        if (!$user->hasRole('client')) {
            $user->assignRole('client');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // La raison sociale est chiffrée en base: on retrouve la fiche par user_id.
        $client = Client::firstOrNew(['user_id' => $user->id]);

        $client->fill([
            'raison_sociale' => $clientName,
            'sigle' => env('BOOTSTRAP_CLIENT_SIGLE'),
            'rccm' => env('BOOTSTRAP_CLIENT_RCCM', 'RCCM-' . strtoupper(substr(md5($clientName), 0, 10))),
            'email' => env('BOOTSTRAP_CLIENT_EMAIL', $userEmail),
            'directeur' => env('BOOTSTRAP_CLIENT_DIRECTEUR'),
            'telephone' => env('BOOTSTRAP_CLIENT_TELEPHONE'),
            'adresse' => env('BOOTSTRAP_CLIENT_ADRESSE'),
            'ville' => env('BOOTSTRAP_CLIENT_VILLE'),
            'is_active' => true,
        ])->save();

        $action = $client->wasRecentlyCreated ? 'créé' : 'mis à jour';
        $this->command?->info("Client {$action} : {$clientName} (#{$client->id})");

        // Jeton de l'API biométrique.
        if ($token = env('CHECKTIME_API_TOKEN')) {
            $config = AccessConfig::firstOrNew(['client_id' => $client->id]);

            // `login` est unique et `password` non nul: on renseigne des valeurs
            // par défaut si l'API n'en exige pas de spécifiques.
            $config->forceFill([
                'client_id' => $client->id,
                'login' => $config->login ?: env('CHECKTIME_API_LOGIN', 'api-' . $client->id),
                'password' => $config->password ?: env('CHECKTIME_API_PASSWORD', ''),
                'general_token' => $token,
            ])->save();

            $this->command?->info('Jeton API enregistré (' . substr($token, 0, 6) . '…).');
        } else {
            $this->command?->warn('CHECKTIME_API_TOKEN absent : synchronisation biométrique inopérante.');
        }

        // Paramètres de communication, requis par les envois automatiques.
        Setting::firstOrCreate(
            ['client_id' => $client->id],
            [
                'email' => env('BOOTSTRAP_CLIENT_EMAIL', $userEmail),
                'email_is_active' => true,
                'email_employees_is_active' => true,
                'sms_is_active' => false,
                'sms_credit' => 0,
            ]
        );

        // Règles d'honoraires aux valeurs du CDC.
        HonorariumSetting::forClient($client->id);

        // Profils et types d'occupation.
        $this->call(HonoraireReferentialSeeder::class);

        $this->command?->newLine();
        $this->command?->info("Connexion : {$userEmail}");
    }
}
