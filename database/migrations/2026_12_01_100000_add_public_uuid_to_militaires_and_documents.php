<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private array $tables = ['militaires', 'certificat_documents'];

    /**
     * Ajoute un identifiant public aléatoire. Les ID et relations existants ne changent pas.
     */
    public function up(): void
    {
        $isPgsql = DB::getDriverName() === 'pgsql';

        foreach ($this->tables as $table) {
            if (Schema::hasColumn($table, 'uuid')) {
                continue;
            }

            Schema::table($table, function (Blueprint $t) {
                $t->uuid('uuid')->nullable();
            });

            // Toutes les lignes, y compris les militaires supprimés (soft delete)
            if ($isPgsql) {
                // gen_random_uuid() est natif depuis PostgreSQL 13 (UUID v4)
                DB::statement("UPDATE {$table} SET uuid = gen_random_uuid() WHERE uuid IS NULL");
                // Couvre aussi les insertions SQL directes hors Eloquent
                DB::statement("ALTER TABLE {$table} ALTER COLUMN uuid SET DEFAULT gen_random_uuid()");
                DB::statement("ALTER TABLE {$table} ALTER COLUMN uuid SET NOT NULL");
            } else {
                DB::table($table)->whereNull('uuid')->select('id')->chunkById(500, function ($rows) use ($table) {
                    foreach ($rows as $row) {
                        DB::table($table)->where('id', $row->id)->update(['uuid' => (string) Str::uuid()]);
                    }
                });
            }

            Schema::table($table, function (Blueprint $t) {
                $t->unique('uuid');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasColumn($table, 'uuid')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropUnique(['uuid']);
                });
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('uuid');
                });
            }
        }
    }
};
