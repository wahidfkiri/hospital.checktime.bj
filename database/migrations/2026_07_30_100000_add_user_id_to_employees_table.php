<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Passerelle entre une fiche personnel et un compte de connexion.
 *
 * Les employes proviennent de la synchronisation biometrique et n'avaient
 * jusqu'ici aucun moyen de se connecter. L'acces est cree a la demande par
 * l'administrateur du client, la colonne reste donc nullable.
 *
 * La suppression du compte ne supprime pas la fiche personnel: seul le lien
 * est rompu (nullOnDelete).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('client_id')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
