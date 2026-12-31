<?php

use App\Models\Militaire;
use App\Models\RegistreOperationnel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('militaires')) {
            return;
        }

        // 1. Nettoyer "Porté disparu ..." placé à tort dans fonction_actuelle et synchroniser position_actuelle
        $disparusParFonction = DB::table('militaires')
            ->whereNull('deleted_at')
            ->whereNotNull('fonction_actuelle')
            ->whereRaw("LOWER(fonction_actuelle) LIKE '%disparu%'")
            ->get(['id', 'fonction_actuelle', 'observations']);

        foreach ($disparusParFonction as $m) {
            $fonction = trim((string) $m->fonction_actuelle);
            $isOnlyLabel = in_array(mb_strtolower($fonction), ['porté disparu', 'porte disparu'], true);

            $updates = [
                'fonction_actuelle' => null,
                'position_actuelle' => 'Porté disparu',
            ];

            if (!$isOnlyLabel) {
                $obs = trim((string) ($m->observations ?? ''));
                if ($obs === '') {
                    $updates['observations'] = $fonction;
                } elseif (!str_contains(mb_strtolower($obs), mb_strtolower($fonction))) {
                    $updates['observations'] = $obs . ' | ' . $fonction;
                }

                if (Schema::hasTable('registres_operationnels')) {
                    DB::table('registres_operationnels')
                        ->where('militaire_id', $m->id)
                        ->where('type_registre_code', RegistreOperationnel::TYPE_DISPARU)
                        ->whereNull('circonstances')
                        ->update(['circonstances' => $fonction]);
                }
            }

            DB::table('militaires')->where('id', $m->id)->update($updates);
        }

        if (Schema::hasTable('registres_operationnels')) {
            $disparusIds = DB::table('registres_operationnels')
                ->whereNull('deleted_at')
                ->where('type_registre_code', RegistreOperationnel::TYPE_DISPARU)
                ->whereNotNull('militaire_id')
                ->pluck('militaire_id')
                ->all();

            if (!empty($disparusIds)) {
                DB::table('militaires')
                    ->whereIn('id', $disparusIds)
                    ->whereNull('deleted_at')
                    ->update(['position_actuelle' => 'Porté disparu']);
            }

            $captifsIds = DB::table('registres_operationnels')
                ->whereNull('deleted_at')
                ->where('type_registre_code', RegistreOperationnel::TYPE_CAPTIVITE)
                ->whereNotNull('militaire_id')
                ->pluck('militaire_id')
                ->all();

            if (!empty($captifsIds)) {
                DB::table('militaires')
                    ->whereIn('id', $captifsIds)
                    ->whereNull('deleted_at')
                    ->update(['position_actuelle' => 'Otage']);
            }
        }

        // 2. Déplacer "Grand Malade" / "Malade (...)" de fonction_actuelle vers status_sanitaire / observations
        $maladesParFonction = DB::table('militaires')
            ->whereNull('deleted_at')
            ->whereNotNull('fonction_actuelle')
            ->whereRaw("LOWER(TRIM(fonction_actuelle)) LIKE 'malade%' OR LOWER(TRIM(fonction_actuelle)) LIKE 'grand malade%'")
            ->get(['id', 'fonction_actuelle', 'status_sanitaire', 'observations']);

        foreach ($maladesParFonction as $m) {
            $fonction = trim((string) $m->fonction_actuelle);
            $lower = mb_strtolower($fonction);
            $shortStatus = str_starts_with($lower, 'grand malade') ? 'Grand malade' : 'Malade';

            $updates = ['fonction_actuelle' => null];
            if (empty(trim((string) ($m->status_sanitaire ?? '')))) {
                $updates['status_sanitaire'] = $shortStatus;
            }

            if (mb_strlen($fonction) > mb_strlen($shortStatus)) {
                $obs = trim((string) ($m->observations ?? ''));
                if ($obs === '') {
                    $updates['observations'] = $fonction;
                } elseif (!str_contains(mb_strtolower($obs), mb_strtolower($fonction))) {
                    $updates['observations'] = $obs . ' | ' . $fonction;
                }
            }

            DB::table('militaires')->where('id', $m->id)->update($updates);
        }

        Militaire::incrementCacheVersion();
    }

    public function down(): void
    {
        // Nettoyage de cohérence de données : pas de retour en arrière souhaitable.
    }
};
