<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `password_reset_tokens` (nommage Laravel 10+), lue par
 * App\Console\Commands\ClearExpiredPasswordTokens.
 *
 * Elle etait enregistree dans la table `migrations` sous le nom
 * « password_reset_tokens » sans fichier correspondant.
 *
 * A noter: config/auth.php pointe encore la table historique
 * `password_resets` (creee par 2014_10_12_100000). Les deux coexistent donc,
 * et la commande de nettoyage ne purge que la premiere.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('password_reset_tokens')) {
            return;
        }

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
    }
};
