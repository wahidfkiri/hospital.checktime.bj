<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Colonnes de `employee_schedules` presentes en production mais qu'aucune
 * migration ne creait: elles avaient ete ajoutees a la main.
 *
 * Sans elles, la migration suivante
 * (2026_01_15_172333_add_rotation_columns_to_employee_schedules_table)
 * echoue en indexant `schedule_date`, ce qui bloque toute reinstallation.
 *
 * Types repris du modele App\Models\EmployeeSchedule (casts `schedule_date`
 * => date, `is_working_day` => boolean, relation `workHourType`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_schedules', function (Blueprint $table) {
            if (!Schema::hasColumn('employee_schedules', 'work_hour_type_id')) {
                $table->foreignId('work_hour_type_id')->nullable()->after('specific_date')
                    ->constrained('work_hour_types')->nullOnDelete();
            }

            if (!Schema::hasColumn('employee_schedules', 'is_working_day')) {
                $table->boolean('is_working_day')->default(true)->after('work_hour_type_id');
            }

            if (!Schema::hasColumn('employee_schedules', 'schedule_date')) {
                $table->date('schedule_date')->nullable()->after('schedule_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('employee_schedules', function (Blueprint $table) {
            if (Schema::hasColumn('employee_schedules', 'work_hour_type_id')) {
                $table->dropForeign(['work_hour_type_id']);
                $table->dropColumn('work_hour_type_id');
            }

            $table->dropColumn(['is_working_day', 'schedule_date']);
        });
    }
};
