<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('militaires', 'numero_info')) {
            Schema::table('militaires', function (Blueprint $table) {
                $table->dropColumn('numero_info');
            });
        }

        if (Schema::hasColumn('militaires', 'mle_grm')) {
            Schema::table('militaires', function (Blueprint $table) {
                $table->dropColumn('mle_grm');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
