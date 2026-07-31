<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Types d'occupation: Jour, Nuit, Weekend, Jour ferie...
     * Sert a determiner le taux applicable a une vacation (point 3 du CDC).
     *
     * Regles de rattachement d'une vacation a un type:
     *  - applies_to_holiday : prioritaire si la date est dans `holidays`
     *  - applies_to_weekend : sinon, si la date tombe un samedi ou dimanche
     *  - start_time/end_time: sinon, selon le creneau horaire de la vacation
     */
    public function up(): void
    {
        Schema::create('occupation_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 50);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('applies_to_weekend')->default(false);
            $table->boolean('applies_to_holiday')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['client_id', 'code']);
            $table->index(['client_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('occupation_types');
    }
};
