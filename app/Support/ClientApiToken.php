<?php

namespace App\Support;

use App\Models\AccessConfig;
use App\Models\Client;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/**
 * Ecrivain unique du jeton d'API biometrique d'un client.
 *
 * Le jeton est conserve a deux endroits :
 *   - `access_configs.general_token` fait foi. C'est la colonne que lisent la
 *     synchronisation des pointages, du personnel, des zones et des terminaux ;
 *   - `settings.general_token` en est une copie, pour que le jeton figure aupres
 *     des autres reglages du client.
 *
 * Toute ecriture passe par ici : deux chemins d'ecriture distincts finiraient
 * immanquablement par laisser les deux valeurs diverger, et le jeton affiche ne
 * serait alors plus celui reellement utilise.
 */
class ClientApiToken
{
    /**
     * Enregistre le jeton et ses identifiants associes dans les deux tables.
     *
     * @param  string|null  $login     identifiant API ; conserve tel quel si vide
     * @param  string|null  $password  mot de passe API ; conserve tel quel si null
     */
    public static function store(int $clientId, string $token, ?string $login = null, ?string $password = null): void
    {
        DB::transaction(function () use ($clientId, $token, $login, $password) {
            $acces = AccessConfig::where('client_id', $clientId)->first() ?: new AccessConfig();

            // forceFill : `login` et `password` sont exiges par le schema mais
            // absents du $fillable du modele.
            $acces->forceFill([
                'client_id' => $clientId,
                'login' => !empty($login) ? $login : ($acces->login ?: 'api-' . $clientId),
                'password' => $password ?? ($acces->password ?? ''),
                'general_token' => $token,
            ])->save();

            static::mirrorToSettings($clientId, $token);
        });
    }

    /**
     * Met a jour le seul identifiant API, sans toucher au jeton.
     */
    public static function updateLogin(int $clientId, string $login): void
    {
        $acces = AccessConfig::where('client_id', $clientId)->first();

        if ($acces) {
            $acces->forceFill(['login' => $login])->save();
        }
    }

    /**
     * Recopie le jeton dans `settings`.
     *
     * La ligne peut ne pas exister pour un client ancien ; `settings.email` est
     * non nul au niveau du schema, on retombe donc sur l'e-mail du client.
     */
    public static function mirrorToSettings(int $clientId, ?string $token): void
    {
        $reglages = Setting::where('client_id', $clientId)->first();

        if ($reglages) {
            $reglages->forceFill(['general_token' => $token])->save();

            return;
        }

        Setting::create([
            'client_id' => $clientId,
            'email' => Client::find($clientId)?->email ?? '',
            'general_token' => $token,
            'email_is_active' => true,
            'email_employees_is_active' => true,
            'sms_is_active' => false,
            'sms_credit' => 0,
        ]);
    }

    /**
     * Jeton effectivement utilise par les synchronisations.
     */
    public static function current(int $clientId): ?string
    {
        return AccessConfig::where('client_id', $clientId)->value('general_token');
    }
}
