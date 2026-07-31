<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Postes (point 4 du CDC).
     * `hourly_rate` = taux de base du poste. Il sert de valeur de repli lorsque
     * aucune ligne de `rates` ne correspond au contexte de la vacation
     * (specialite x profil x type d'occupation).
     */
    public function up(): void
    {
        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->enum('staff_type', ['soignant', 'administration'])->default('soignant');
            $table->foreignId('speciality_id')->nullable()->constrained('specialities')->nullOnDelete();
            $table->foreignId('staff_profile_id')->nullable()->constrained('staff_profiles')->nullOnDelete();
            $table->string('name');
            $table->decimal('hourly_rate', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['client_id', 'name']);
            $table->index(['client_id', 'is_active']);
            $table->index(['client_id', 'staff_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('positions');
    }
};
