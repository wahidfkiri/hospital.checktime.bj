<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call([
            // Habilitations du module Honoraires (rôle « client »).
            HonorairePermissionSeeder::class,

            // Profils et types d'occupation, consommés par les taux et les postes.
            HonoraireReferentialSeeder::class,
        ]);
    }
}
