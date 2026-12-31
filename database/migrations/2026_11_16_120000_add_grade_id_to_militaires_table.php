<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('militaires', 'grade_id')) {
            Schema::table('militaires', function (Blueprint $table) {
                $table->foreignId('grade_id')
                    ->nullable()
                    ->after('grade_actuel')
                    ->constrained('grades')
                    ->nullOnDelete()
                    ->index();
            });
        }

        // Remplissage automatique et immédiat des grade_id pour tous les militaires existants
        // Sous-requête corrélée : syntaxe commune à PostgreSQL et SQLite (tests).
        $correspond = 'LOWER(TRIM(militaires.grade_actuel)) IN (LOWER(TRIM(g.nom_grade)), LOWER(TRIM(g.code_grade)))';
        DB::statement("
            UPDATE militaires
            SET grade_id = (SELECT MIN(g.id) FROM grades g WHERE {$correspond})
            WHERE grade_id IS NULL
              AND EXISTS (SELECT 1 FROM grades g WHERE {$correspond})
        ");

        // Index composé si statut_code existe
        if (Schema::hasColumn('militaires', 'statut_code')) {
            DB::statement("
                CREATE INDEX IF NOT EXISTS militaires_statut_grade_id_idx
                ON militaires (statut_code, grade_id)
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP INDEX IF EXISTS militaires_statut_grade_id_idx");

        if (Schema::hasColumn('militaires', 'grade_id')) {
            Schema::table('militaires', function (Blueprint $table) {
                $table->dropForeign(['grade_id']);
                $table->dropColumn('grade_id');
            });
        }
    }
};
