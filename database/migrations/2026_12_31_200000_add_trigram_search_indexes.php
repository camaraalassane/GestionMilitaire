<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute les index trigrammes PostgreSQL (pg_trgm) pour accélérer
     * les recherches ILIKE '%...%' sur 100 000+ fiches militaires.
     */
    public function up(): void
    {
        if (Schema::hasTable('militaires') && !Schema::hasIndex('militaires', 'idx_militaires_telephone')) {
            Schema::table('militaires', function (Blueprint $table) {
                $table->index('telephone', 'idx_militaires_telephone');
            });
        }

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        try {
            DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        } catch (\Throwable $e) {
            // Si le rôle DB n'a pas le privilège CREATE EXTENSION, on vérifie si pg_trgm est déjà installée.
        }

        $hasTrgm = DB::selectOne("SELECT 1 AS ok FROM pg_extension WHERE extname = 'pg_trgm'");
        if (!$hasTrgm) {
            return;
        }

        DB::statement('CREATE INDEX IF NOT EXISTS idx_militaires_nom_trgm ON militaires USING gin (LOWER(nom) gin_trgm_ops)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_militaires_prenom_trgm ON militaires USING gin (LOWER(prenom) gin_trgm_ops)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_militaires_matricule_trgm ON militaires USING gin (LOWER(matricule) gin_trgm_ops)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_militaires_nina_trgm ON militaires USING gin (LOWER(COALESCE(numero_nina, \'\')) gin_trgm_ops)');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS idx_militaires_nom_trgm');
            DB::statement('DROP INDEX IF EXISTS idx_militaires_prenom_trgm');
            DB::statement('DROP INDEX IF EXISTS idx_militaires_matricule_trgm');
            DB::statement('DROP INDEX IF EXISTS idx_militaires_nina_trgm');
        }

        if (Schema::hasTable('militaires') && Schema::hasIndex('militaires', 'idx_militaires_telephone')) {
            Schema::table('militaires', function (Blueprint $table) {
                $table->dropIndex('idx_militaires_telephone');
            });
        }
    }
};
