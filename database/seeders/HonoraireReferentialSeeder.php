<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\OccupationType;
use App\Models\StaffProfile;
use Illuminate\Database\Seeder;

/**
 * Pre-remplit les deux referentiels que le CDC consomme sans les decrire:
 * les profils du personnel et les types d'occupation.
 *
 * Idempotent: relancable sans creer de doublons.
 */
class HonoraireReferentialSeeder extends Seeder
{
    private const PROFILES = [
        'Professeur',
        'Docteur',
        'Infirmier',
        'Aide-soignant',
    ];

    private const OCCUPATION_TYPES = [
        [
            'name' => 'Jour',
            'code' => 'JOUR',
            'start_time' => '07:00',
            'end_time' => '19:00',
            'applies_to_weekend' => false,
            'applies_to_holiday' => false,
        ],
        [
            'name' => 'Nuit',
            'code' => 'NUIT',
            'start_time' => '19:00',
            'end_time' => '07:00',
            'applies_to_weekend' => false,
            'applies_to_holiday' => false,
        ],
        [
            'name' => 'Week-end',
            'code' => 'WEEKEND',
            'start_time' => null,
            'end_time' => null,
            'applies_to_weekend' => true,
            'applies_to_holiday' => false,
        ],
        [
            'name' => 'Jour férié',
            'code' => 'FERIE',
            'start_time' => null,
            'end_time' => null,
            'applies_to_weekend' => false,
            'applies_to_holiday' => true,
        ],
    ];

    public function run(): void
    {
        Client::query()->each(function (Client $client) {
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

            $this->command?->info("Référentiels honoraires initialisés pour le client #{$client->id}");
        });
    }
}
