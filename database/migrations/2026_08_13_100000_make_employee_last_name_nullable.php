<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `employees.last_name` etait declaree NOT NULL.
 *
 * Or l'API biometrique ne renseigne pas systematiquement ce champ : pour le
 * client CICA, le nom complet tient dans `first_name` (« KOBRE Sylvie ») et
 * `last_name` reste vide.
 *
 * Consequence : chaque employe echouait a l'insertion avec
 * « Column 'last_name' cannot be null ». L'erreur etant interceptee et
 * journalisee employe par employe dans EmployeeController::bulkUpsertEmployees(),
 * la synchronisation se terminait sans alerte tout en n'inserant personne — et
 * la synchronisation des pointages, qui part des employes locaux, ne trouvait
 * alors rien a traiter.
 *
 * `doctrine/dbal` n'est pas installe : on passe par une instruction SQL brute
 * plutot que par ->change().
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('employees', 'last_name')) {
            return;
        }

        DB::statement('ALTER TABLE `employees` MODIFY `last_name` VARCHAR(255) NULL');
    }

    public function down(): void
    {
        if (!Schema::hasColumn('employees', 'last_name')) {
            return;
        }

        // Les valeurs nulles doivent disparaitre avant de retablir la contrainte.
        DB::table('employees')->whereNull('last_name')->update(['last_name' => '']);
        DB::statement('ALTER TABLE `employees` MODIFY `last_name` VARCHAR(255) NOT NULL');
    }
};
