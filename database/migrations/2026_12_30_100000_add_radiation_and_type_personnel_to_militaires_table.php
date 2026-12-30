<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute le type de personnel (militaire / civil) et la date de radiation.
     */
    public function up(): void
    {
        Schema::table('militaires', function (Blueprint $table) {
            if (!Schema::hasColumn('militaires', 'type_personnel')) {
                $table->string('type_personnel', 20)->default('militaire')->after('matricule');
            }
            if (!Schema::hasColumn('militaires', 'date_radiation')) {
                $table->date('date_radiation')->nullable()->after('date_deces');
            }
        });
    }

    /**
     * Annule les ajouts de colonnes.
     */
    public function down(): void
    {
        Schema::table('militaires', function (Blueprint $table) {
            if (Schema::hasColumn('militaires', 'date_radiation')) {
                $table->dropColumn('date_radiation');
            }
            if (Schema::hasColumn('militaires', 'type_personnel')) {
                $table->dropColumn('type_personnel');
            }
        });
    }
};
