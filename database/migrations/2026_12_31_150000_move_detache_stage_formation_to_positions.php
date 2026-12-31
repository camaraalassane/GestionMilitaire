<?php

use App\Models\Militaire;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        if (Schema::hasTable('positions')) {
            $defaults = [
                ['nom' => 'En activité', 'code' => 'ACT', 'type' => 'administrative', 'description' => 'En poste dans une unité organique de la DTTIA'],
                ['nom' => 'En détachement', 'code' => 'DET', 'type' => 'administrative', 'description' => "Placé en détachement auprès d'une institution, ministère ou organisme partenaire"],
                ['nom' => 'En stage', 'code' => 'STG', 'type' => 'administrative', 'description' => "En stage au Mali ou à l'extérieur"],
                ['nom' => 'En formation', 'code' => 'FRM', 'type' => 'administrative', 'description' => 'En formation initiale ou continue en école militaire'],
                ['nom' => 'En mission', 'code' => 'MIS', 'type' => 'operationnelle', 'description' => 'Déployé en mission opérationnelle'],
                ['nom' => 'Otage', 'code' => 'OTG', 'type' => 'operationnelle', 'description' => 'Retenu en captivité / otage'],
                ['nom' => 'Porté disparu', 'code' => 'DSP', 'type' => 'operationnelle', 'description' => 'Porté disparu en opération ou en service'],
                ['nom' => 'En désertion', 'code' => 'DES', 'type' => 'administrative', 'description' => 'Absence irrégulière / désertion signalée'],
                ['nom' => 'Procédure en cours', 'code' => 'PROC', 'type' => 'administrative', 'description' => 'Dossier administratif ou disciplinaire en cours de traitement'],
            ];

            foreach ($defaults as $pos) {
                $exists = DB::table('positions')
                    ->whereRaw('LOWER(TRIM(nom)) = ?', [mb_strtolower($pos['nom'])])
                    ->exists();
                if (!$exists) {
                    DB::table('positions')->insert(array_merge($pos, [
                        'est_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]));
                }
            }
        }

        if (!Schema::hasTable('militaires')) {
            return;
        }

        $conserverPositionSpeciale = function (?string $pos): bool {
            $p = mb_strtolower(trim((string) $pos));
            if ($p === '') {
                return false;
            }
            return str_contains($p, 'disparu')
                || (str_contains($p, 'otage') && !str_contains($p, 'ex-otage') && !str_contains($p, 'ex otage'))
                || (str_contains($p, 'désert') || str_contains($p, 'desert'))
                || str_contains($p, 'procédure')
                || str_contains($p, 'procedure');
        };

        $mapping = [
            "LOWER(TRIM(COALESCE(statut, ''))) IN ('détaché', 'detache')" => 'En détachement',
            "LOWER(TRIM(COALESCE(statut, ''))) IN ('stage', 'en stage')" => 'En stage',
            "LOWER(TRIM(COALESCE(statut, ''))) = 'formation'" => 'En formation',
        ];

        foreach ($mapping as $whereRaw => $targetPos) {
            $rows = DB::table('militaires')
                ->whereNull('deleted_at')
                ->whereRaw($whereRaw)
                ->get(['id', 'position_actuelle']);

            foreach ($rows as $row) {
                $update = [
                    'statut' => 'actif',
                    'updated_at' => $now,
                ];
                if (!$conserverPositionSpeciale($row->position_actuelle)) {
                    $update['position_actuelle'] = $targetPos;
                }
                DB::table('militaires')->where('id', $row->id)->update($update);
            }
        }

        Militaire::incrementCacheVersion();
    }

    public function down(): void
    {
        // Migration de normalisation des statuts vers position_actuelle.
    }
};
