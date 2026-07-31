<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration de reference pour `daily_attendances`.
 *
 * Cette migration etait enregistree dans la table `migrations` sans que son
 * fichier soit present dans le depot: la table existait en production mais
 * aucune installation neuve ne pouvait la recreer. Le schema ci-dessous est
 * releve sur la base de production (SHOW CREATE TABLE).
 *
 * A ne pas confondre avec `2025_12_03_192010_create_daily_attendance_table`
 * (singulier), qui creait une table aux colonnes differentes, aujourd'hui
 * supprimee et remplacee par celle-ci. C'est bien `daily_attendances` que
 * cible le modele App\Models\DailyAttendance.
 *
 * Le garde `hasTable` rend la migration inoffensive la ou la table existe deja.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('daily_attendances')) {
            return;
        }

        Schema::create('daily_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('emp_code', 50);
            $table->date('attendance_date');
            $table->timestamp('check_in')->nullable();
            $table->timestamp('check_out')->nullable();
            $table->integer('work_hours')->nullable()->comment('En minutes');
            $table->string('status', 20)->default('PRESENT')
                ->comment('PRESENT, ABSENT, LATE, EARLY_LEAVE, HALF_DAY');
            $table->boolean('is_late')->default(false);
            $table->boolean('is_early_leave')->default(false);
            $table->boolean('is_overtime')->default(false);
            $table->text('notes')->nullable();
            $table->json('raw_data')->nullable()->comment("Données brutes de l'API");
            $table->timestamps();

            $table->unique(['client_id', 'employee_id', 'attendance_date'], 'unique_attendance');
            $table->index(['client_id', 'attendance_date']);
            $table->index(['employee_id', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_attendances');
    }
};
