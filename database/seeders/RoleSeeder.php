<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Les trois roles de l'application.
 *
 *   super-admin : administre toutes les fonctionnalites, tous clients
 *                 confondus. Il travaille dans le contexte d'un client
 *                 qu'il selectionne (voir App\Support\CurrentClient).
 *                 Il satisfait toute permission via Gate::before, declare
 *                 dans App\Providers\AuthServiceProvider.
 *
 *   client      : administrateur d'un client. Comportement historique de
 *                 l'application.
 *
 *   employee    : membre du personnel. Accede uniquement a son propre
 *                 espace (/mon-espace) : planning, pointages, honoraires,
 *                 demandes.
 *
 * Idempotent.
 */
class RoleSeeder extends Seeder
{
    public const ROLES = [
        'super-admin' => 'Administrateur général',
        'client' => 'Administrateur du client',
        'employee' => 'Membre du personnel',
    ];

    public function run(): void
    {
        foreach (array_keys(self::ROLES) as $name) {
            Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info('Rôles disponibles : ' . implode(', ', array_keys(self::ROLES)));
    }
}
