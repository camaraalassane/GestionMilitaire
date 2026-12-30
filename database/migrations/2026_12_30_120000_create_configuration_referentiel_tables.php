<?php

use App\Support\SpaReferentiel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('regions')) {
            Schema::create('regions', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('nom', 255);
                $table->text('description')->nullable();
                $table->integer('ordre')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('unites')) {
            Schema::create('unites', function (Blueprint $table) {
                $table->id();
                $table->foreignId('region_id')->nullable()->constrained('regions')->nullOnDelete();
                $table->string('nom', 255)->unique();
                $table->string('code', 50)->nullable();
                $table->string('categorie', 50)->default('propre_dttia')->index();
                $table->string('tableau_spa', 10)->nullable();
                $table->string('type', 100)->nullable();
                $table->boolean('est_operationnelle')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('positions')) {
            Schema::create('positions', function (Blueprint $table) {
                $table->id();
                $table->string('nom', 255)->unique();
                $table->string('code', 50)->nullable();
                $table->string('type', 50)->default('administrative');
                $table->text('description')->nullable();
                $table->boolean('est_active')->default(true);
                $table->timestamps();
            });
        }

        $this->seedReferentiels();
    }

    public function down(): void
    {
        Schema::dropIfExists('positions');
        Schema::dropIfExists('unites');
        Schema::dropIfExists('regions');
    }

    private function seedReferentiels(): void
    {
        $now = date('Y-m-d H:i:s');

        $regionDescriptions = [
            'DRTTIA N°1' => ['nom' => 'DRTTIA N°1 — Gao / Ménaka', 'desc' => 'Direction Régionale des Transmissions N°1 (Gao / Ménaka)', 'ordre' => 1],
            'DRTTIA N°2' => ['nom' => 'DRTTIA N°2 — Ségou / San', 'desc' => 'Direction Régionale des Transmissions N°2 (Ségou / Diabaly / San)', 'ordre' => 2],
            'DRTTIA N°3' => ['nom' => 'DRTTIA N°3 — Kati / Bamako / Koulikoro / Nara', 'desc' => 'Direction Régionale des Transmissions N°3 (PC/DTTIA, Kati, Bamako, Koulikoro, Nara)', 'ordre' => 3],
            'DRTTIA N°4' => ['nom' => 'DRTTIA N°4 — Kayes / Nioro / Kita', 'desc' => 'Direction Régionale des Transmissions N°4 (Kayes / Nioro / Kita)', 'ordre' => 4],
            'DRTTIA N°5' => ['nom' => 'DRTTIA N°5 — Tombouctou / Goundam', 'desc' => 'Direction Régionale des Transmissions N°5 (Tombouctou / Goundam)', 'ordre' => 5],
            'DRTTIA N°6' => ['nom' => 'DRTTIA N°6 — Sévaré / Mopti', 'desc' => 'Direction Régionale des Transmissions N°6 (Sévaré / Mopti)', 'ordre' => 6],
            'DRTTIA N°7' => ['nom' => 'DRTTIA N°7 — Kidal / Tessalit / Aguel-Hoc', 'desc' => 'Direction Régionale des Transmissions N°7 (Kidal / Tessalit / Aguel-Hoc)', 'ordre' => 7],
            'DRTTIA N°8' => ['nom' => 'DRTTIA N°8 — Sikasso / Bougouni / Koutiala', 'desc' => 'Direction Régionale des Transmissions N°8 (Sikasso / Bougouni / Koutiala)', 'ordre' => 8],
        ];

        $regionIdByCode = [];
        foreach (SpaReferentiel::REGIONS as $idx => $code) {
            $meta = $regionDescriptions[$code] ?? ['nom' => $code, 'desc' => null, 'ordre' => $idx + 1];
            $existing = DB::table('regions')->where('code', $code)->first();
            if (!$existing) {
                $id = DB::table('regions')->insertGetId([
                    'code' => $code,
                    'nom' => $meta['nom'],
                    'description' => $meta['desc'],
                    'ordre' => $meta['ordre'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $regionIdByCode[$code] = $id;
            } else {
                $regionIdByCode[$code] = $existing->id;
            }
        }

        $insertUnite = function (array $payload) use ($now) {
            $exists = DB::table('unites')->whereRaw('LOWER(TRIM(nom)) = ?', [mb_strtolower(trim($payload['nom']))])->exists();
            if (!$exists) {
                DB::table('unites')->insert(array_merge($payload, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        };

        // 1. Structures de détachement (Tableaux B, B1, B3)
        foreach (['B' => 'Institution / Commandement', 'B1' => 'Structure / Organisme spécialisé', 'B3' => 'Ministère / Organisme partenaire'] as $tbl => $typeLabel) {
            foreach (SpaReferentiel::TABLEAUX_UNITES[$tbl] as $nom) {
                $insertUnite([
                    'region_id' => null,
                    'nom' => $nom,
                    'code' => null,
                    'categorie' => 'detachement',
                    'tableau_spa' => $tbl,
                    'type' => $typeLabel,
                    'est_operationnelle' => true,
                ]);
            }
        }

        // Extra détachement existant en base (ex: B.A.F.S)
        if (Schema::hasTable('militaires')) {
            $detUnites = DB::table('militaires')
                ->whereNull('deleted_at')
                ->whereRaw("TRIM(LOWER(COALESCE(statut, ''))) IN ('détaché', 'detache')")
                ->whereNotNull('unite')
                ->where('unite', '!=', '')
                ->distinct()
                ->pluck('unite');
            foreach ($detUnites as $u) {
                $insertUnite([
                    'region_id' => null,
                    'nom' => trim((string) $u),
                    'code' => null,
                    'categorie' => 'detachement',
                    'tableau_spa' => null,
                    'type' => 'Structure de détachement',
                    'est_operationnelle' => true,
                ]);
            }
        }

        // 2. Stages
        foreach (["STAGE A L'EXTERIEUR DU MALI", "STAGE A L'INTERIEUR DU MALI"] as $sNom) {
            $insertUnite([
                'region_id' => null,
                'nom' => $sNom,
                'code' => null,
                'categorie' => 'stage',
                'tableau_spa' => 'B2',
                'type' => 'Stage',
                'est_operationnelle' => true,
            ]);
        }

        // 3. Formations / Écoles
        foreach (['ECOLE DE GUERRE', 'EAO', 'EMIA', 'ESO', 'PMK'] as $fNom) {
            $insertUnite([
                'region_id' => $regionIdByCode['DRTTIA N°3'] ?? null,
                'nom' => $fNom,
                'code' => null,
                'categorie' => 'formation',
                'tableau_spa' => 'B2',
                'type' => 'École / Centre de formation',
                'est_operationnelle' => true,
            ]);
        }

        // 4. Unités propres à la DTTIA réparties par DRTTIA N°1..8
        $actifRows = [];
        if (Schema::hasTable('militaires')) {
            $actifRows = DB::table('militaires')
                ->whereNull('deleted_at')
                ->whereRaw("TRIM(LOWER(COALESCE(statut, ''))) = 'actif'")
                ->whereNotNull('unite')
                ->where('unite', '!=', '')
                ->selectRaw('unite, region, COUNT(*) as total')
                ->groupBy('unite', 'region')
                ->get()
                ->map(fn ($r) => [
                    'unite' => $r->unite,
                    'region' => $r->region,
                    'total' => (int) $r->total,
                ])
                ->all();
        }

        $dttiaData = SpaReferentiel::unitesDttiaParRegionData($actifRows);
        foreach ($dttiaData['byRegion'] as $regCode => $groups) {
            $regId = $regionIdByCode[$regCode] ?? null;
            foreach ($groups[0]['items'] ?? [] as $item) {
                $uNom = $item['value'];
                $type = match (true) {
                    str_contains(mb_strtoupper($uNom), 'CCL') => 'Compagnie / CCL',
                    str_contains(mb_strtoupper($uNom), 'CTA') => 'Compagnie / CTA',
                    str_contains(mb_strtoupper($uNom), 'CIM') => 'Compagnie / CIM',
                    str_contains(mb_strtoupper($uNom), 'CSK') => 'Compagnie / CSK',
                    str_contains(mb_strtoupper($uNom), 'EEI') => 'Escadron / EEI',
                    str_contains(mb_strtoupper($uNom), 'DRTTIA') => 'Direction Régionale',
                    str_contains(mb_strtoupper($uNom), 'PC/DTTIA') || str_contains(mb_strtoupper($uNom), 'SD-') => 'État-Major / PC',
                    str_contains(mb_strtoupper($uNom), 'ETIA') => 'École / Instruction',
                    str_contains(mb_strtoupper($uNom), 'GTIA') => 'GTIA',
                    default => 'Unité DTTIA',
                };
                $tableauSpa = in_array(mb_strtoupper($uNom), ['DIRPA', 'DMHTA', 'MCAR'], true) ? 'B2' : null;
                $insertUnite([
                    'region_id' => $regId,
                    'nom' => $uNom,
                    'code' => null,
                    'categorie' => 'propre_dttia',
                    'tableau_spa' => $tableauSpa,
                    'type' => $type,
                    'est_operationnelle' => true,
                ]);
            }
        }

        // 5. Positions administratives / opérationnelles
        $defaultPositions = [
            ['nom' => 'En activité', 'code' => 'ACT', 'type' => 'administrative', 'description' => 'En poste dans une unité organique de la DTTIA'],
            ['nom' => 'En détachement', 'code' => 'DET', 'type' => 'administrative', 'description' => 'Placé en détachement auprès d\'une institution, ministère ou organisme partenaire'],
            ['nom' => 'En stage', 'code' => 'STG', 'type' => 'administrative', 'description' => 'En stage au Mali ou à l\'extérieur'],
            ['nom' => 'En formation', 'code' => 'FRM', 'type' => 'administrative', 'description' => 'En formation initiale ou continue en école militaire'],
            ['nom' => 'En mission', 'code' => 'MIS', 'type' => 'operationnelle', 'description' => 'Déployé en mission opérationnelle'],
            ['nom' => 'Otage', 'code' => 'OTG', 'type' => 'operationnelle', 'description' => 'Retenu en captivité / otage'],
            ['nom' => 'Porté disparu', 'code' => 'DSP', 'type' => 'operationnelle', 'description' => 'Porté disparu en opération ou en service'],
            ['nom' => 'Permission / Congé', 'code' => 'CONG', 'type' => 'administrative', 'description' => 'En permission ou congé régulier'],
            ['nom' => 'Évacuation sanitaire (EVASAN)', 'code' => 'EVASAN', 'type' => 'operationnelle', 'description' => 'Évacué pour soins médicaux'],
            ['nom' => 'Disponibilité / Hors cadre', 'code' => 'DISP', 'type' => 'administrative', 'description' => 'En position de disponibilité administrative'],
        ];

        foreach ($defaultPositions as $pos) {
            $exists = DB::table('positions')->whereRaw('LOWER(TRIM(nom)) = ?', [mb_strtolower($pos['nom'])])->exists();
            if (!$exists) {
                DB::table('positions')->insert(array_merge($pos, [
                    'est_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }
};
