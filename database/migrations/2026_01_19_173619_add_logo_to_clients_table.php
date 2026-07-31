<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration de reference reconstituee (fichier absent du depot).
 * `logo` figure dans le $fillable de App\Models\Client et alimente l'en-tete
 * des exports PDF.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (!Schema::hasColumn('clients', 'logo')) {
                $table->string('logo')->nullable()->after('adresse');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('logo');
        });
    }
};
