<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Une ligne par vacation: ce sont les lignes 01, 02, 03... des fiches
     * "presence et ponctualite" (8.2) et "pointage des honoraires" (8.3).
     */
    public function up(): void
    {
        Schema::create('honorarium_line_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained('honorarium_lines')->cascadeOnDelete();
            $table->unsignedInteger('sequence');

            $table->dateTime('planned_start');
            $table->dateTime('planned_end');
            $table->dateTime('actual_start')->nullable();
            $table->dateTime('actual_end')->nullable();

            $table->integer('planned_minutes')->default(0);
            $table->integer('validated_minutes')->default(0);
            $table->integer('late_minutes')->default(0);
            $table->integer('early_leave_minutes')->default(0);
            $table->integer('overtime_minutes')->default(0);
            $table->boolean('is_absence')->default(false);

            $table->foreignId('occupation_type_id')->nullable()
                ->constrained('occupation_types')->nullOnDelete();
            $table->decimal('hourly_rate', 12, 2)->default(0);
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('observation')->nullable();
            $table->timestamps();

            $table->index(['line_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('honorarium_line_details');
    }
};
