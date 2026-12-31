<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index alignés sur les requêtes réellement exécutées par la liste des militaires et les compteurs d'alertes.
     *
     * Les filtres écrivent TRIM(LOWER(COALESCE(statut, ''))) : un index simple sur `statut` ne sert donc jamais.
     * PostgreSQL permet d'indexer l'expression elle-même.
     */
    public function up(): void
    {
        if (Schema::hasTable('alertes')) {
            DB::statement('CREATE INDEX IF NOT EXISTS idx_alertes_militaire_est_vue ON alertes (militaire_id, est_vue)');
        }

        if (DB::getDriverName() !== 'pgsql' || !Schema::hasTable('militaires')) {
            return;
        }

        DB::statement("CREATE INDEX IF NOT EXISTS idx_militaires_statut_norm ON militaires ((TRIM(LOWER(COALESCE(statut, '')))))");
        DB::statement('CREATE INDEX IF NOT EXISTS idx_militaires_grade_actuel_norm ON militaires ((TRIM(LOWER(grade_actuel))))');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_militaires_unite ON militaires (unite)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_militaires_region ON militaires (region)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS idx_alertes_militaire_est_vue');
        DB::statement('DROP INDEX IF EXISTS idx_militaires_statut_norm');
        DB::statement('DROP INDEX IF EXISTS idx_militaires_grade_actuel_norm');
        DB::statement('DROP INDEX IF EXISTS idx_militaires_unite');
        DB::statement('DROP INDEX IF EXISTS idx_militaires_region');
    }
};
