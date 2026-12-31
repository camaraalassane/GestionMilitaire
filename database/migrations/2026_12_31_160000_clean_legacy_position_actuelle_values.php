<?php

use App\Models\Militaire;
use App\Support\SpaReferentiel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('positions') || !Schema::hasTable('militaires')) {
            return;
        }

        $now = now();
        $officialByLower = DB::table('positions')
            ->pluck('nom')
            ->mapWithKeys(fn ($nom) => [mb_strtolower(trim((string) $nom)) => (string) $nom])
            ->all();

        $uniteCatByLower = Schema::hasTable('unites')
            ? DB::table('unites')->get(['nom', 'categorie'])
                ->mapWithKeys(fn ($u) => [mb_strtolower(trim((string) $u->nom)) => (string) $u->categorie])
                ->all()
            : [];

        $detacheTableauxUnites = array_merge(
            SpaReferentiel::TABLEAUX_UNITES['B'] ?? [],
            SpaReferentiel::TABLEAUX_UNITES['B1'] ?? [],
            SpaReferentiel::TABLEAUX_UNITES['B3'] ?? []
        );
        $detacheSet = array_fill_keys(array_map('mb_strtolower', $detacheTableauxUnites), true);
        $formationSet = array_fill_keys(['ecole de guerre', 'eao', 'emia', 'eso', 'pmk'], true);
        $stageSet = array_fill_keys(["stage a l'exterieur du mali", "stage a l'interieur du mali"], true);

        $rows = DB::table('militaires')
            ->whereNull('deleted_at')
            ->get(['id', 'statut', 'position_actuelle', 'unite']);

        foreach ($rows as $row) {
            $posRaw = trim((string) ($row->position_actuelle ?? ''));
            $posLow = mb_strtolower($posRaw);
            $statutLow = mb_strtolower(trim((string) ($row->statut ?? '')));

            // Déjà une position officielle : normaliser simplement la casse si nécessaire
            if ($posLow !== '' && isset($officialByLower[$posLow])) {
                if ($posRaw !== $officialByLower[$posLow]) {
                    DB::table('militaires')->where('id', $row->id)->update([
                        'position_actuelle' => $officialByLower[$posLow],
                        'updated_at' => $now,
                    ]);
                }
                continue;
            }

            // Militaires sortis (retraités, radiés, décédés) avec ancienne valeur non officielle (ex: "exclu")
            if (in_array($statutLow, ['retraité', 'retraite', 'radiation', 'radié', 'radie', 'décédé', 'decede'], true) || str_starts_with($statutLow, 'retrait') || str_starts_with($statutLow, 'radi') || str_starts_with($statutLow, 'déc') || str_starts_with($statutLow, 'dec')) {
                if ($posRaw !== '') {
                    DB::table('militaires')->where('id', $row->id)->update([
                        'position_actuelle' => null,
                        'updated_at' => $now,
                    ]);
                }
                continue;
            }

            // Détermination de la position officielle pour les militaires actifs/en service
            $uniteNorm = SpaReferentiel::normalizeUnite($row->unite);
            $uniteNormLow = $uniteNorm ? mb_strtolower(trim($uniteNorm)) : mb_strtolower(trim((string) ($row->unite ?? '')));
            $cat = $uniteCatByLower[$uniteNormLow] ?? $uniteCatByLower[mb_strtolower(trim((string) ($row->unite ?? '')))] ?? null;

            if ($posLow === 'evasan' || $uniteNormLow === 'evasan') {
                $targetPos = $officialByLower['évacuation sanitaire (evasan)'] ?? 'Évacuation sanitaire (EVASAN)';
            } elseif ($cat === 'formation' || isset($formationSet[$uniteNormLow])) {
                $targetPos = $officialByLower['en formation'] ?? 'En formation';
            } elseif ($cat === 'stage' || isset($stageSet[$uniteNormLow])) {
                $targetPos = $officialByLower['en stage'] ?? 'En stage';
            } elseif ($cat === 'detachement' || isset($detacheSet[$uniteNormLow])) {
                $targetPos = $officialByLower['en détachement'] ?? 'En détachement';
            } else {
                $targetPos = $officialByLower['en activité'] ?? 'En activité';
            }

            DB::table('militaires')->where('id', $row->id)->update([
                'position_actuelle' => $targetPos,
                'updated_at' => $now,
            ]);
        }

        Militaire::incrementCacheVersion();
    }

    public function down(): void
    {
        // Nettoyage irréversible des anciennes chaînes d'unité dans position_actuelle.
    }
};
