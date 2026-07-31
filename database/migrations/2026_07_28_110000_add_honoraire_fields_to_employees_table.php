<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Point 5 du CDC: le personnel porte desormais une adresse, un poste,
     * une banque et un numero de compte.
     *
     * `address` etait deja saisie dans l'interface et transmise a l'API
     * biometrique, mais n'avait aucune colonne locale: elle etait donc
     * systematiquement vide a la relecture.
     *
     * Ces quatre champs sont saisis manuellement et ne proviennent pas de
     * l'API: la synchronisation ne doit jamais les ecraser (voir
     * Vendor\Employee\Controllers\EmployeeController::bulkUpsertEmployees).
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('address', 500)->nullable()->after('email');
            $table->foreignId('position_id')->nullable()->after('address')
                ->constrained('positions')->nullOnDelete();
            $table->foreignId('bank_id')->nullable()->after('position_id')
                ->constrained('banks')->nullOnDelete();
            $table->text('account_number')->nullable()->after('bank_id');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['position_id']);
            $table->dropForeign(['bank_id']);
            $table->dropColumn(['address', 'position_id', 'bank_id', 'account_number']);
        });
    }
};
