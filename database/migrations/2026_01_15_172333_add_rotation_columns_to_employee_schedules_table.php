<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Les gardes rendent la migration rejouable: l'ALTER des colonnes et la
        // creation des index sont deux instructions distinctes cote MySQL, la
        // premiere peut donc avoir abouti alors que la seconde a echoue.
        Schema::table('employee_schedules', function (Blueprint $table) {
            // Colonnes pour le type rotation
            if (!Schema::hasColumn('employee_schedules', 'work_days_count')) {
                $table->integer('work_days_count')->nullable()->after('repeat_weekly');
            }

            if (!Schema::hasColumn('employee_schedules', 'rest_days_count')) {
                $table->integer('rest_days_count')->nullable()->after('work_days_count');
            }

            if (!Schema::hasColumn('employee_schedules', 'daily_hours')) {
                $table->decimal('daily_hours', 4, 2)->nullable()->after('rest_days_count');
            }

            // Colonne pour l'utilisateur créateur
            if (!Schema::hasColumn('employee_schedules', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('notes');
            }
        });

        // Index pour optimiser les requêtes
        Schema::table('employee_schedules', function (Blueprint $table) {
            $table->index(['employee_id', 'schedule_date']);
            $table->index(['schedule_type', 'start_date', 'end_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_schedules', function (Blueprint $table) {
            $table->dropColumn(['work_days_count', 'rest_days_count', 'daily_hours', 'created_by']);
            $table->dropIndex(['employee_id', 'schedule_date']);
            $table->dropIndex(['schedule_type', 'start_date', 'end_date']);
        });
    }
};