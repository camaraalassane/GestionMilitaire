<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Corrige les libellés « conditions remplies le conditions remplies » et supprime les doublons d'alertes.
     */
    public function up(): void
    {
        // 1. Corriger les messages mal formés ("conditions remplies le conditions remplies", "ancienneté atteinte le conditions remplies")
        $malFormees = DB::table('alertes')
            ->where('message', 'like', '%le conditions remplies%')
            ->get(['id', 'message']);

        foreach ($malFormees as $row) {
            $msg = str_replace(
                [
                    '(conditions remplies le conditions remplies)',
                    '(ancienneté atteinte le conditions remplies)',
                ],
                '(conditions remplies)',
                (string) $row->message
            );

            if ($msg !== $row->message) {
                DB::table('alertes')
                    ->where('id', $row->id)
                    ->update(['message' => $msg]);
            }
        }

        // 2. Dédupliquer toutes les alertes identiques (même militaire, type et message)
        $toutes = DB::table('alertes')
            ->orderByDesc('est_vue')
            ->orderBy('id')
            ->get(['id', 'militaire_id', 'type_alerte', 'message']);

        $vues = [];
        $aSupprimer = [];

        foreach ($toutes as $alerte) {
            $cle = $alerte->militaire_id . '|' . $alerte->type_alerte . '|' . (string) $alerte->message;
            if (isset($vues[$cle])) {
                $aSupprimer[] = $alerte->id;
            } else {
                $vues[$cle] = true;
            }
        }

        foreach (array_chunk($aSupprimer, 500) as $chunk) {
            DB::table('alertes')->whereIn('id', $chunk)->delete();
        }

        Cache::forget('alertes:non_vues_count');
        Cache::forget('alertes:non_vues_count_gendarme');
        Cache::forget('dashboard:statistiques_cards');
        Cache::forget('alertes:statistiques_globales');
        if (class_exists(\App\Models\Militaire::class)) {
            \App\Models\Militaire::incrementCacheVersion();
        }
    }

    public function down(): void
    {
        // Migration corrective de nettoyage, pas de retour arrière.
    }
};
