<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registres_operationnels', function (Blueprint $table) {
            $table->json('etat_precedent')->nullable();
        });

        // MCAR figure dans le tableau B2 officiel mais n'avait pas été inséré.
        if (!DB::table('unites')->where('nom', 'MCAR')->exists()) {
            DB::table('unites')->insert([
                'nom' => 'MCAR', 'categorie' => 'propre_dttia', 'tableau_spa' => 'B2',
                'est_operationnelle' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('registres_operationnels', function (Blueprint $table) {
            $table->dropColumn('etat_precedent');
        });
    }
};
