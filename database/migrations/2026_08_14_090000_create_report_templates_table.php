<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modeles d'edition des rapports.
 *
 * Un modele retient les colonnes qu'un client veut voir sortir sur son PDF,
 * regroupees par section (« tables » au sens du cahier des charges), ainsi que
 * quelques options de mise en page. `report_key` permet d'etendre le mecanisme
 * a d'autres rapports sans nouvelle table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();

            // Longueurs volontairement courtes : les trois colonnes composent un
            // index unique, et utf8mb4 quadruple le cout en octets.
            $table->string('report_key', 64)->default('presence-ponctualite');
            $table->string('name', 150);
            $table->string('description', 255)->nullable();

            // Cles de colonnes retenues, dans l'ordre d'affichage.
            $table->json('columns');
            // Orientation, ligne de totaux, cartouche de signatures.
            $table->json('options')->nullable();

            $table->boolean('is_default')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['client_id', 'report_key', 'name'], 'report_templates_client_key_name_unique');
            $table->index(['client_id', 'report_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_templates');
    }
};
