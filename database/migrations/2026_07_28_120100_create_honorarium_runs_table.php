<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cloture mensuelle des honoraires.
     *
     * Le calcul est fige a la validation pour que la fiche envoyee au
     * personnel, le recapitulatif du directeur et l'etat de virement affichent
     * tous exactement le meme montant, meme si le planning ou les pointages
     * sont modifies apres coup.
     */
    public function up(): void
    {
        Schema::create('honorarium_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->smallInteger('period_year');
            $table->tinyInteger('period_month');
            $table->enum('status', ['draft', 'validated', 'paid'])->default('draft');
            $table->decimal('total_gross', 14, 2)->default(0);
            $table->decimal('total_net', 14, 2)->default(0);
            $table->dateTime('generated_at')->nullable();
            $table->dateTime('validated_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['client_id', 'period_year', 'period_month']);
            $table->index(['client_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('honorarium_runs');
    }
};
