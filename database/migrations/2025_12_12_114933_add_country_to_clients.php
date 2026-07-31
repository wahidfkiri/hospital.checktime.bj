<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration de reference reconstituee: elle etait enregistree dans la table
 * `migrations` sans que son fichier soit present dans le depot.
 *
 * Colonnes deduites du code: `ville` est utilisee par
 * App\Models\Client::scopeSearch() et getAdresseCompleteAttribute(),
 * `country` donne son nom a la migration.
 *
 * Le nom de fichier reprend celui enregistre a l'origine pour qu'une base
 * anterieure ne la rejoue pas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (!Schema::hasColumn('clients', 'country')) {
                $table->string('country')->nullable()->after('adresse');
            }

            if (!Schema::hasColumn('clients', 'ville')) {
                $table->string('ville', 100)->nullable()->after('adresse');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['country', 'ville']);
        });
    }
};
