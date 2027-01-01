<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Resynchronise les alertes avec les éligibilités de l'année en cours
     * pour supprimer les reliquats des années précédentes (2026, doublons contrat, etc.).
     */
    public function up(): void
    {
        if (Schema::hasTable('alertes') && Schema::hasTable('militaires') && DB::table('militaires')->exists()) {
            Artisan::call('alertes:check');
        }
    }

    public function down(): void
    {
        // Resynchronisation des alertes ; pas de retour arrière nécessaire.
    }
};
