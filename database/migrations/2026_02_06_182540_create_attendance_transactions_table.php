<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration de reference pour `attendance_transactions` (pointages bruts).
 *
 * La table existait en production sans aucune migration, ni fichier ni
 * enregistrement: elle avait ete creee a la main. Le schema ci-dessous est
 * releve sur la base de production (SHOW CREATE TABLE).
 *
 * Le garde `hasTable` rend la migration inoffensive la ou la table existe deja.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('attendance_transactions')) {
            return;
        }

        Schema::create('attendance_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_attendance_id')->nullable()
                ->constrained('daily_attendances')->nullOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('emp_code', 50);
            $table->bigInteger('transaction_id')->unique();
            $table->timestamp('punch_time');
            $table->string('punch_state', 10)->nullable();
            $table->integer('verify_type')->nullable();
            $table->string('work_code', 50)->nullable();
            $table->string('terminal_sn', 100)->nullable();
            $table->string('terminal_alias', 100)->nullable();
            $table->string('area_alias', 100)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->string('gps_location')->nullable();
            $table->string('mobile', 20)->nullable();
            $table->integer('source')->nullable();
            $table->integer('purpose')->nullable();
            $table->string('crc')->nullable();
            $table->boolean('is_attendance')->default(true);
            $table->text('reserved')->nullable();
            $table->timestamp('upload_time')->nullable();
            $table->string('sync_status', 50)->nullable();
            $table->timestamp('sync_time')->nullable();
            $table->decimal('temperature', 5, 2)->nullable();
            $table->boolean('mask_flag')->nullable();
            $table->string('company', 100)->nullable();
            $table->string('terminal', 50)->nullable();
            $table->boolean('processed')->default(false);
            $table->timestamps();

            $table->index(['client_id', 'emp_code', 'punch_time']);
            $table->index(['employee_id', 'punch_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_transactions');
    }
};
