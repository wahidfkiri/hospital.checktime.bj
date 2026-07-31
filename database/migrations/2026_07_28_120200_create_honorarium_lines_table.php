<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Une ligne par personnel et par mois: le total de la fiche d'honoraires.
     * Poste, taux, banque et numero de compte sont copies (snapshot) pour que
     * la cloture reste lisible meme si le referentiel evolue ensuite.
     */
    public function up(): void
    {
        Schema::create('honorarium_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_id')->constrained('honorarium_runs')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();

            // Snapshots
            $table->string('employee_name');
            $table->string('position_name')->nullable();
            $table->decimal('hourly_rate', 12, 2)->default(0);
            $table->string('bank_name')->nullable();
            $table->text('account_number')->nullable();

            // Temps, en minutes
            $table->integer('planned_minutes')->default(0);
            $table->integer('worked_minutes')->default(0);
            $table->integer('validated_minutes')->default(0);
            $table->integer('late_minutes')->default(0);
            $table->integer('early_leave_minutes')->default(0);
            $table->integer('overtime_minutes')->default(0);

            // Assiduite
            $table->integer('planned_shifts')->default(0);
            $table->integer('attended_shifts')->default(0);
            $table->integer('absence_count')->default(0);
            $table->decimal('presence_rate', 5, 2)->default(0);
            $table->decimal('punctuality_rate', 5, 2)->default(0);

            // Montants
            $table->decimal('gross_amount', 14, 2)->default(0);
            $table->decimal('late_penalty_amount', 14, 2)->default(0);
            $table->decimal('absence_penalty_amount', 14, 2)->default(0);
            $table->decimal('overtime_bonus_amount', 14, 2)->default(0);
            $table->decimal('net_amount', 14, 2)->default(0);

            $table->text('observation')->nullable();
            $table->timestamps();

            $table->unique(['run_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('honorarium_lines');
    }
};
