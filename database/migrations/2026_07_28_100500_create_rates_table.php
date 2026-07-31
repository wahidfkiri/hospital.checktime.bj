<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Taux horaires contextuels (point 3 du CDC):
     * taux = f(specialite, type d'occupation, profil).
     *
     * `speciality_id` / `staff_profile_id` a NULL = "s'applique a toutes".
     * L'index unique ne couvre pas les combinaisons a NULL (MySQL considere
     * chaque NULL comme distinct): l'unicite fonctionnelle est verifiee dans
     * Vendor\Honoraire\Controllers\RateController.
     */
    public function up(): void
    {
        Schema::create('rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('speciality_id')->nullable()->constrained('specialities')->cascadeOnDelete();
            $table->foreignId('staff_profile_id')->nullable()->constrained('staff_profiles')->cascadeOnDelete();
            $table->foreignId('occupation_type_id')->constrained('occupation_types')->cascadeOnDelete();
            $table->decimal('hourly_rate', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(
                ['client_id', 'speciality_id', 'staff_profile_id', 'occupation_type_id'],
                'rates_context_unique'
            );
            $table->index(['client_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rates');
    }
};
