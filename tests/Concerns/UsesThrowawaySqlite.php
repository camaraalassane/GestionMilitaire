<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Pour les tests qui construisent leur propre schéma avec Schema::dropAllTables().
 *
 * Ils travaillent toujours dans une base SQLite en mémoire, jetée à la fin du test,
 * quelle que soit la configuration (variables DB_*, config en cache sur un serveur).
 * Sans cela, lancés sur une vraie base, ils en supprimeraient toutes les tables.
 */
trait UsesThrowawaySqlite
{
    protected function useThrowawaySqlite(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'session.driver' => 'array',
        ]);
        DB::purge('sqlite');

        if (DB::connection()->getDatabaseName() !== ':memory:') {
            $this->fail('Base de test inattendue : ' . DB::connection()->getDatabaseName());
        }
    }
}
