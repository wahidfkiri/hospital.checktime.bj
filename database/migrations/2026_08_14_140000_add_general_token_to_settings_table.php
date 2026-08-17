<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Jeton d'API biometrique reporte dans `settings`.
 *
 * Le jeton continue de vivre dans `access_configs.general_token` : c'est la
 * colonne que lisent la synchronisation des pointages, du personnel, des zones
 * et des terminaux. `settings.general_token` en est une copie, tenue a jour par
 * App\Support\ClientApiToken, afin que le jeton soit consultable la ou se
 * trouvent les autres reglages du client.
 *
 * Pas d'index unique ici : l'unicite est deja portee par `access_configs`, et
 * la dedoubler ferait remonter des erreurs depuis la mauvaise table.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('settings', 'general_token')) {
            return;
        }

        Schema::table('settings', function (Blueprint $table) {
            $table->string('general_token', 255)->nullable()->after('email');
        });

        // Reprise de l'existant : sans cela, la colonne resterait vide pour tous
        // les clients deja en place jusqu'a leur prochaine modification.
        DB::table('settings')
            ->join('access_configs', 'access_configs.client_id', '=', 'settings.client_id')
            ->update(['settings.general_token' => DB::raw('access_configs.general_token')]);
    }

    public function down(): void
    {
        if (!Schema::hasColumn('settings', 'general_token')) {
            return;
        }

        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('general_token');
        });
    }
};
