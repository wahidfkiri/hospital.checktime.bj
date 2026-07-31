<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Habilitations du module Honoraires.
 *
 * Le projet n'utilisait jusqu'ici que le role `client`, sans aucune permission.
 * Ce seeder introduit un premier jeu de permissions, limite au module, et
 * l'attribue integralement au role `client` afin que le comportement actuel
 * soit strictement preserve.
 *
 * Idempotent: relancable sans effet de bord.
 */
class HonorairePermissionSeeder extends Seeder
{
    /** @var array<string, string> permission => libelle */
    public const PERMISSIONS = [
        'honoraire.referentiels.view' => 'Consulter les référentiels (banques, spécialités, profils, types d\'occupation, taux, postes)',
        'honoraire.referentiels.manage' => 'Créer, modifier et supprimer les référentiels',
        'honoraire.settings.view' => 'Consulter les règles de pénalités et avantages',
        'honoraire.settings.manage' => 'Modifier les règles de pénalités et avantages',
        'honoraire.runs.view' => 'Consulter le calcul mensuel des honoraires',
        'honoraire.runs.generate' => 'Générer la clôture mensuelle',
        'honoraire.runs.validate' => 'Valider une clôture et la marquer payée',
        'honoraire.reports.view' => 'Générer les états des honoraires',
    ];

    /** Role auquel les permissions sont attribuees par defaut. */
    private const DEFAULT_ROLE = 'client';

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(self::PERMISSIONS) as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => self::DEFAULT_ROLE, 'guard_name' => 'web']);

        // givePermissionTo est additif: les permissions deja accordees au role,
        // y compris hors module, sont conservees.
        $role->givePermissionTo(array_keys(self::PERMISSIONS));

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info(
            count(self::PERMISSIONS) . " permissions du module Honoraires attribuées au rôle « " . self::DEFAULT_ROLE . " »."
        );
    }
}
