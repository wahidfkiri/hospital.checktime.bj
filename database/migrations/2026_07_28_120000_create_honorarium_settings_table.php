<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Point 6.1 du CDC: regles des penalites et avantages.
     * Les valeurs entre crochets du cahier des charges sont ici parametrables.
     *
     * `penalty_mode` leve l'ambiguite du CDC sur les seuils:
     *  - once        : la penalite s'applique une seule fois des le seuil atteint
     *  - per_tranche : elle s'applique par tranche entamee (defaut)
     */
    public function up(): void
    {
        Schema::create('honorarium_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete()->unique();

            // Penalites de retard et d'absence
            $table->boolean('penalty_enabled')->default(true);
            $table->unsignedInteger('absence_count_threshold')->default(1);
            $table->decimal('absence_penalty_percent', 5, 2)->default(7.00);
            $table->unsignedInteger('late_minutes_threshold')->default(30);
            $table->decimal('late_penalty_percent', 5, 2)->default(5.00);

            // Avantage heures supplementaires
            $table->boolean('overtime_enabled')->default(true);
            $table->unsignedInteger('overtime_minutes_threshold')->default(30);
            $table->decimal('overtime_bonus_percent', 5, 2)->default(5.00);

            $table->enum('penalty_mode', ['once', 'per_tranche'])->default('per_tranche');

            // Tolerance d'appariement d'un pointage a une vacation planifiee.
            $table->unsignedInteger('punch_tolerance_minutes')->default(240);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('honorarium_settings');
    }
};
