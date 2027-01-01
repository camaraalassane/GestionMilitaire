<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ORDRE_PROGRESSION = ['BE', 'CAT1', 'CAT2', 'CIA', 'BA1', 'BA2'];

    /**
     * Réordonne chronologiquement les dates d'obtention déjà saisies lorsque
     * les niveaux d'un même militaire ont été mélangés (BE <= CAT1 <= CAT2 <= CIA <= BA1 <= BA2).
     */
    public function up(): void
    {
        if (!Schema::hasTable('certificat_militaire') || !Schema::hasTable('certificats')) {
            return;
        }

        $rankByNiveau = array_flip(self::ORDRE_PROGRESSION);

        $rows = DB::table('certificat_militaire as cm')
            ->join('certificats as c', 'c.id', '=', 'cm.certificat_id')
            ->whereIn('c.niveau_certificat', self::ORDRE_PROGRESSION)
            ->whereNotNull('cm.date_obtention')
            ->select('cm.id as pivot_id', 'cm.militaire_id', 'c.niveau_certificat', 'cm.date_obtention')
            ->get();

        $parMilitaire = [];
        foreach ($rows as $row) {
            $parMilitaire[$row->militaire_id][] = [
                'pivot_id' => (int) $row->pivot_id,
                'rank' => $rankByNiveau[$row->niveau_certificat],
                'date' => substr((string) $row->date_obtention, 0, 10),
            ];
        }

        DB::transaction(function () use ($parMilitaire) {
            foreach ($parMilitaire as $entries) {
                if (count($entries) < 2) {
                    continue;
                }

                usort($entries, fn ($a, $b) => $a['rank'] <=> $b['rank']);

                $actuelles = array_column($entries, 'date');
                $triees = $actuelles;
                sort($triees, SORT_STRING);

                if ($actuelles === $triees) {
                    continue;
                }

                foreach ($entries as $index => $entry) {
                    if ($entry['date'] !== $triees[$index]) {
                        DB::table('certificat_militaire')
                            ->where('id', $entry['pivot_id'])
                            ->update([
                                'date_obtention' => $triees[$index],
                                'updated_at' => now(),
                            ]);
                    }
                }
            }
        });

        if (class_exists(\App\Models\Militaire::class)) {
            \App\Models\Militaire::incrementCacheVersion();
        }
    }

    public function down(): void
    {
        // Réalignement des dates d'obtention déjà existantes ; pas de retour arrière destructif.
    }
};
