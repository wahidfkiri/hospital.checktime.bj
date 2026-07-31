<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Colonne `is_active` attendue par le code mais qu'aucune migration ne creait.
 *
 * App\Http\Controllers\LeaveController::index() filtre dessus: sur une base
 * reconstruite depuis les migrations, l'ecran Conges levait une erreur SQL.
 * Meme constat pour l'espace du personnel (choix du type de conge).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            if (!Schema::hasColumn('leave_types', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
