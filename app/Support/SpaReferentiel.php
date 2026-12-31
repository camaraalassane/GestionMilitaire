<?php

namespace App\Support;

use App\Models\Militaire;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SpaReferentiel
{
    /**
     * Liste officielle des 8 Régions DRTTIA (Onglet SPA - Tableau "A").
     */
    public const REGIONS = [
        'DRTTIA N°1',
        'DRTTIA N°2',
        'DRTTIA N°3',
        'DRTTIA N°4',
        'DRTTIA N°5',
        'DRTTIA N°6',
        'DRTTIA N°7',
        'DRTTIA N°8',
    ];

    /**
     * Unités / Structures regroupées selon les tableaux B, B1, B2, B3 du classeur modèle.
     */
    public const TABLEAUX_UNITES = [
        'B' => [
            'PRESIDENCE',
            'PRIMATURE',
            'MDAC',
            'EMPPR',
            'ANSE',
            'IGAS',
            'DFM (MDAC)',
            'EMGA',
            'BIR',
            'EMAT PRM',
            'QG POLICE MILITAIRE',
            'ONAC',
        ],
        'B2' => [
            'DIRPA',
            'DMHTA',
            'ECOLE DE GUERRE',
            'EAO',
            'EMIA',
            'ESO',
            'PMK',
            "STAGE A L'EXTERIEUR DU MALI",
            "STAGE A L'INTERIEUR DU MALI",
            'MCAR',
        ],
        'B1' => [
            'GRANDE CHANCELLERIE',
            'MATD',
            'DSM',
            'DEM',
            'DSSA',
            'DCA',
            'DSMIL',
            'EMP',
            'BAFS',
            'AMA SNJ',
            'MUHDATP',
            'CEMOC (Algérie)',
        ],
        'B3' => [
            "Centre de Traitement des Données de l’Etat Civil.",
            'CNCMAPR',
            'MSPC',
            'DRHA',
            'MCENMA',
            'MAECI',
            'AIGE',
        ],
    ];

    /**
     * Ordre officiel des grades dans l'onglet SPA (Tableau "A") et l'onglet Évolution.
     */
    public const GRADES_SPA = [
        'GDD',
        'GDB',
        'CLM',
        'COL',
        'LCL',
        'CDT',
        'CNE',
        'LTN',
        'SLT',
        'EOA',
        'ACM',
        'ADC',
        'ADJ',
        'SCH',
        'SGT',
        'ESOA',
        'CAL',
        '1CL',
        '2CL',
        'CIVIL',
    ];

    /**
     * Ordre des grades militaires uniquement (sans CIVIL) pour Tableaux B/B1/B2/B3 et Personnel Féminin.
     */
    public const GRADES_MILITAIRES_SPA = [
        'GDD',
        'GDB',
        'CLM',
        'COL',
        'LCL',
        'CDT',
        'CNE',
        'LTN',
        'SLT',
        'EOA',
        'ACM',
        'ADC',
        'ADJ',
        'SCH',
        'SGT',
        'ESOA',
        'CAL',
        '1CL',
        '2CL',
    ];

    public const GRADES_OFFICIERS = ['GDD', 'GDB', 'CLM', 'COL', 'LCL', 'CDT', 'CNE', 'LTN', 'SLT', 'EOA'];
    public const GRADES_SOUS_OFFICIERS = ['ACM', 'ADC', 'ADJ', 'SCH', 'SGT', 'ESOA'];
    public const GRADES_MDR = ['CAL', '1CL', '2CL'];

    /**
     * Libellés complets des codes grades SPA.
     */
    public const GRADES_LIBELLES = [
        'GDD' => 'Général de division',
        'GDB' => 'Général de brigade',
        'CLM' => 'Colonel-Major',
        'COL' => 'Colonel',
        'LCL' => 'Lieutenant-colonel',
        'CDT' => 'Commandant',
        'CNE' => 'Capitaine',
        'LTN' => 'Lieutenant',
        'SLT' => 'Sous-lieutenant',
        'EOA' => "Élève Officier d'Active",
        'ACM' => 'Adjudant-Chef major',
        'ADC' => 'Adjudant-Chef',
        'ADJ' => 'Adjudant',
        'SCH' => 'Sergent-Chef',
        'SGT' => 'Sergent',
        'ESOA' => "Élève Sous-Officier d'Active",
        'CAL' => 'Caporal',
        '1CL' => 'Soldat 1ère classe',
        '2CL' => 'Soldat 2ème classe',
        'CIVIL' => 'Personnel Civil',
    ];

    /**
     * Statuts comptabilisés comme présents en activité dans la SPA.
     */
    public const STATUTS_SPA_ACTIFS = [
        'actif',
        'formation',
        'stage',
        'détaché',
        'detache',
        'en stage',
        'en mission',
        'déserteur',
        'deserteur',
        'procédure en cours',
        'procedure en cours',
    ];

    /**
     * Statuts considérés comme perte par radiation.
     */
    public const STATUTS_RADIATION = [
        'radiation',
        'radié',
        'radie',
    ];

    /**
     * Régions issues de la page Configuration (repli sur la liste officielle).
     *
     * @return string[]
     */
    public static function regions(): array
    {
        return self::configuration()['regions'];
    }

    /**
     * Unités des tableaux B, B2, B1, B3 issues de la page Configuration.
     *
     * @return array<string, string[]>
     */
    public static function tableauxUnites(): array
    {
        return self::configuration()['tableaux'];
    }

    private const MEMO = 'spa.referentiel';

    /**
     * Oublie le référentiel gardé en mémoire (après modification de la configuration).
     */
    public static function oublier(): void
    {
        app()->forgetInstance(self::MEMO);
        self::$regionMemo = [];
        self::$uniteMemo = [];
    }

    /** Résultats de normalisation déjà calculés : peu de valeurs distinctes pour des milliers de fiches. */
    private static array $regionMemo = [];
    private static array $uniteMemo = [];

    private static function configuration(): array
    {
        // Appelé pour chaque militaire : le cache disque n'est lu qu'une fois par requête.
        if (!app()->bound(self::MEMO)) {
            app()->instance(self::MEMO, self::chargerConfiguration());
        }

        return app(self::MEMO);
    }

    private static function chargerConfiguration(): array
    {
        // La version change à chaque modification d'une région ou d'une unité.
        $v = Militaire::getCacheVersion();

        return Cache::remember("v{$v}:spa:referentiel", 3600, function () {
            $regions = self::REGIONS;
            $regionNames = [
                'DRTTIA N°1' => 'DRTTIA N°1 — Gao / Ménaka',
                'DRTTIA N°2' => 'DRTTIA N°2 — Ségou / San',
                'DRTTIA N°3' => 'DRTTIA N°3 — Kati / Bamako / Koulikoro / Nara',
                'DRTTIA N°4' => 'DRTTIA N°4 — Kayes / Nioro / Kita',
                'DRTTIA N°5' => 'DRTTIA N°5 — Tombouctou / Goundam',
                'DRTTIA N°6' => 'DRTTIA N°6 — Sévaré / Mopti',
                'DRTTIA N°7' => 'DRTTIA N°7 — Kidal / Tessalit / Aguel-Hoc',
                'DRTTIA N°8' => 'DRTTIA N°8 — Sikasso / Bougouni / Koutiala',
            ];
            $tableaux = self::TABLEAUX_UNITES;
            $stages = null;
            $formations = null;
            $dttiaParRegion = null;
            $excludedFromDttia = [];
            $gradeIdToSpa = [];
            $gradesLibelles = self::GRADES_LIBELLES;

            if (Schema::hasTable('regions') && Schema::hasTable('unites')) {
                $regionRows = DB::table('regions')->orderBy('ordre')->orderBy('code')->get(['id', 'code', 'nom']);
                if ($regionRows->isNotEmpty()) {
                    $regions = $regionRows->pluck('code')->all();
                    $regionNames = [];
                    $regionCodeById = [];
                    foreach ($regionRows as $regRow) {
                        $regionCodeById[(int) $regRow->id] = $regRow->code;
                        $regionNames[$regRow->code] = !empty($regRow->nom) ? $regRow->nom : $regRow->code;
                    }
                } else {
                    $regionCodeById = [];
                }

                $allUnites = DB::table('unites')
                    ->orderBy('id')
                    ->get(['nom', 'categorie', 'tableau_spa', 'region_id', 'est_operationnelle']);

                if ($allUnites->isNotEmpty()) {
                    $actives = $allUnites->filter(fn ($u) => $u->est_operationnelle === null || (bool) $u->est_operationnelle);

                    foreach ($tableaux as $key => $officielles) {
                        $noms = $allUnites->where('tableau_spa', $key)->pluck('nom')->all();
                        // Ordre officiel d'abord, puis les unités ajoutées.
                        $tableaux[$key] = array_values(array_merge(
                            array_intersect($officielles, $noms),
                            array_diff($noms, $officielles)
                        ));
                    }

                    $stageList = $actives->where('categorie', 'stage')->pluck('nom')->values()->all();
                    if (!empty($stageList)) {
                        $stages = $stageList;
                    }

                    $formationList = $actives->where('categorie', 'formation')->pluck('nom')->values()->all();
                    if (!empty($formationList)) {
                        $formations = $formationList;
                    }

                    $dttiaByReg = [];
                    foreach ($regions as $rCode) {
                        $dttiaByReg[$rCode] = [];
                    }
                    foreach ($actives as $u) {
                        $cat = (string) ($u->categorie ?? '');
                        if (in_array($cat, ['detachement', 'stage'], true)) {
                            $excludedFromDttia[mb_strtolower(trim((string) $u->nom))] = true;
                            continue;
                        }
                        if ($u->region_id && isset($regionCodeById[(int) $u->region_id])) {
                            $rCode = $regionCodeById[(int) $u->region_id];
                            $dttiaByReg[$rCode][] = (string) $u->nom;
                        }
                    }
                    $dttiaParRegion = $dttiaByReg;
                }
            }

            if (Schema::hasTable('grades')) {
                $gradeRows = DB::table('grades')->get(['id', 'nom_grade', 'code_grade']);
                $bySpaCode = [];
                foreach ($gradeRows as $g) {
                    $spaCode = self::resolveGradeSpaCodeFromText($g->code_grade ?: $g->nom_grade, $g->nom_grade);
                    $gradeIdToSpa[(int) $g->id] = $spaCode;
                    $bySpaCode[$spaCode][] = (string) $g->nom_grade;
                }
                foreach ($bySpaCode as $spaCode => $noms) {
                    if (count($noms) === 1) {
                        $gradesLibelles[$spaCode] = $noms[0];
                    }
                }
            }

            return [
                'regions' => $regions,
                'regionNames' => $regionNames,
                'tableaux' => $tableaux,
                'stages' => $stages,
                'formations' => $formations,
                'dttiaParRegion' => $dttiaParRegion,
                'excludedFromDttia' => $excludedFromDttia,
                'gradeIdToSpa' => $gradeIdToSpa,
                'gradesLibelles' => $gradesLibelles,
            ];
        });
    }

    /**
     * Libellés des grades SPA synchronisés avec la table `grades`.
     *
     * @return array<string, string>
     */
    public static function gradesLibelles(): array
    {
        return self::configuration()['gradesLibelles'] ?? self::GRADES_LIBELLES;
    }

    /**
     * Retourne la liste plate de toutes les unités des tableaux SPA.
     */
    public static function toutesUnites(): array
    {
        $t = self::tableauxUnites();

        return array_merge($t['B'], $t['B2'], $t['B1'], $t['B3']);
    }

    /**
     * Retourne les régions formatées pour PrimeVue Select.
     */
    public static function regionsOptions(): array
    {
        return array_map(fn (string $r) => ['label' => $r, 'value' => $r], self::regions());
    }

    /**
     * Retourne les unités groupées par tableau pour PrimeVue Select (avec optionGroupLabel).
     */
    public static function unitesGroupedOptions(): array
    {
        $groups = [
            'B' => 'Tableau "B" — Institutions & Commandements',
            'B2' => 'Tableau "B2" — Directions, Écoles & Stages',
            'B1' => 'Tableau "B1" — Structures & Organismes Spécialisés',
            'B3' => 'Tableau "B3" — Autres Structures & Ministères',
        ];

        $out = [];
        foreach ($groups as $key => $label) {
            $out[] = [
                'label' => $label,
                'items' => array_map(
                    fn (string $u) => ['label' => $u, 'value' => $u],
                    self::tableauxUnites()[$key]
                ),
            ];
        }

        return $out;
    }

    /**
     * Unités / Positions réservées exclusivement au statut « détaché » (Tableaux B, B1, B3).
     *
     * @param string[] $extraPositions
     */
    public static function unitesDetachementGroupedOptions(array $extraPositions = []): array
    {
        $groups = [
            'B' => 'Institutions & Commandements (Tableau B)',
            'B1' => 'Structures & Organismes Spécialisés (Tableau B1)',
            'B3' => 'Ministères & Organismes Civils / Partenaires (Tableau B3)',
        ];

        $knownLower = [];
        $out = [];
        foreach ($groups as $key => $label) {
            $items = [];
            foreach (self::tableauxUnites()[$key] as $u) {
                $knownLower[mb_strtolower(trim($u))] = true;
                $items[] = ['label' => $u, 'value' => $u];
            }
            $out[] = [
                'label' => $label,
                'items' => $items,
            ];
        }

        $extrasClean = [];
        foreach ($extraPositions as $pos) {
            $p = trim((string) $pos);
            if ($p === '') {
                continue;
            }
            $pLower = mb_strtolower($p);
            if (isset($knownLower[$pLower])) {
                continue;
            }
            $knownLower[$pLower] = true;
            $extrasClean[] = ['label' => $p, 'value' => $p];
        }
        $formationOpts = self::unitesFormationGroupedOptions();
        if (!empty($formationOpts[0]['items'])) {
            $out[] = [
                'label' => 'Écoles & Centres (Encadrement détaché — Tableau B2)',
                'items' => $formationOpts[0]['items'],
            ];
        }

        if (!empty($extrasClean)) {
            $out[] = [
                'label' => 'Autres positions de détachement existantes',
                'items' => $extrasClean,
            ];
        }

        return $out;
    }

    /**
     * Positions réservées au statut « stage » (synchronisées avec la table `unites`).
     */
    public static function unitesStageGroupedOptions(): array
    {
        $items = self::configuration()['stages'] ?? [
            "STAGE A L'EXTERIEUR DU MALI",
            "STAGE A L'INTERIEUR DU MALI",
        ];

        return [[
            'label' => 'Positions de Stage',
            'items' => array_map(fn (string $u) => ['label' => $u, 'value' => $u], $items),
        ]];
    }

    /**
     * Écoles et centres réservés au statut « formation » (synchronisés avec la table `unites`).
     */
    public static function unitesFormationGroupedOptions(): array
    {
        $items = self::configuration()['formations'] ?? [
            'ECOLE DE GUERRE',
            'EAO',
            'EMIA',
            'ESO',
            'PMK',
        ];

        return [[
            'label' => 'Écoles & Centres de Formation',
            'items' => array_map(fn (string $u) => ['label' => $u, 'value' => $u], $items),
        ]];
    }

    /**
     * Unités propres à la DTTIA réparties par les 8 régions DRTTIA (exclut détachés B/B1/B3 et stages).
     *
     * @param array<int, array{unite: string, region: ?string, total: int}> $dbActifRows
     * @return array{grouped: array, byRegion: array, uniteToRegion: array<string, string>}
     */
    public static function unitesDttiaParRegionData(array $dbActifRows = []): array
    {
        $config = self::configuration();
        $excluded = $config['excludedFromDttia'] ?? [];
        foreach (['B', 'B1', 'B3'] as $k) {
            foreach (self::tableauxUnites()[$k] as $u) {
                $excluded[mb_strtolower(trim($u))] = true;
            }
        }
        foreach ($config['stages'] ?? ["STAGE A L'EXTERIEUR DU MALI", "STAGE A L'INTERIEUR DU MALI"] as $s) {
            $excluded[mb_strtolower(trim($s))] = true;
        }

        // Unités par région depuis la table `unites` / `regions` (repli sur la liste officielle si absentes)
        $canonicalByRegion = $config['dttiaParRegion'] ?? [
            'DRTTIA N°1' => [
                'DRTTIA N°1', '132°CCL/Gao', '131°CCL/Gao', '111°CCL/Ménaka', 'GAO', 'GTIA SONY ALIBER', 'EVASAN',
            ],
            'DRTTIA N°2' => [
                'DRTTIA N°2', '211°CCL/Ségou', '221°CCL/Diabaly', '217°CSM', '23°RIM SAN', 'GTIA ELHADJ OUMAR TALL', 'Saye', 'CFP/BAPHO',
            ],
            'DRTTIA N°3' => [
                'DRTTIA N°3', 'PC/DTTIA', 'ETIA', '312°CTA', '3°RM/Kati', '322°CIM/NARA', '323°CSK/Koulikoro',
                'DRTTIA N°3/Kati', 'DIRPA', 'PCIAT-Sud', "CENTRE D'ECOUTE KATI", 'EMIA', 'ESO', 'PMK',
                'ECOLE DE GUERRE', 'EAO', 'DMHTA', 'SD-RH', 'SD-TIC', 'SP-DIRECTEUR', 'SF/PC/DTTIA', 'SF ETIA',
                'Hopital Militaire/PC/DTTIA', 'Safo/PC/DTTIA', 'GTIA NANGUI/Mourdiah',
            ],
            'DRTTIA N°4' => [
                'DRTTIA N°4', '411°CCL/Kayes', '421°EEI/Nioro', '42°EEI', '41°RIM(Kayes)', '42°REI(Nioro)',
                'GTIA Kita', 'GTIA Diéma', 'GTIA Sandaré',
            ],
            'DRTTIA N°5' => [
                'DRTTIA N°5', '511°CCL/Tombouctou', '522°CIM/Goundam', '53°RIM TOMBOUCTOU',
            ],
            'DRTTIA N°6' => [
                'DRTTIA N°6', '611°CCL/Sevaré', '661°CCL/Sevaré', 'GTIA KONNA', 'SECTEUR4/Sévaré',
            ],
            'DRTTIA N°7' => [
                'DRTTIA N°7', '711°CCL/Tessalit', '713°CN/Aguel-Hoc', '713°CN', '721°CCL/Kidal',
                '721°CCL(PC Kidal)', '721°CCL', '731°CCL/Abeïbara', '731°CCL', '72°RIM/Kidal', '74°REI/Kidal',
                'GTIA SAMATINE', 'GTIA SANEY', 'GTIA SANEY/Kidal', 'GTIA OUAGADOU', 'GTIA OUAGADOU/Kidal',
                'Escadron ASSAHATT',
            ],
            'DRTTIA N°8' => [
                'DRTTIA N°8', '811°CCL/Sikasso', '82°RGT/Bougouni', '83°RGT/Koutiala', '83°RIM/Koutiala',
                '83°RIM Sikasso', 'GTIA BABEMBA',
            ],
        ];

        $regionNames = $config['regionNames'] ?? [];

        $uniteToRegion = [];
        $bucket = [];
        foreach (self::regions() as $reg) {
            $bucket[$reg] = [];
            foreach ($canonicalByRegion[$reg] ?? [] as $u) {
                $key = mb_strtolower(trim($u));
                $uniteToRegion[$key] = $reg;
                $bucket[$reg][$key] = $u;
            }
        }

        // Déterminer la région majoritaire en base pour les éventuelles autres unités actives non listées ci-dessus
        $dbMaj = [];
        foreach ($dbActifRows as $row) {
            $u = trim((string) ($row['unite'] ?? ''));
            $reg = self::normalizeRegion($row['region'] ?? null);
            $cnt = (int) ($row['total'] ?? 1);
            if ($u === '' || !$reg) {
                continue;
            }
            $uKey = mb_strtolower($u);
            $norm = self::normalizeUnite($u);
            $normKey = $norm ? mb_strtolower($norm) : null;
            if (isset($excluded[$uKey]) || ($normKey && isset($excluded[$normKey]))) {
                continue;
            }
            if (!isset($dbMaj[$uKey])) {
                $dbMaj[$uKey] = ['label' => $u, 'regions' => []];
            }
            $dbMaj[$uKey]['regions'][$reg] = ($dbMaj[$uKey]['regions'][$reg] ?? 0) + $cnt;
        }

        foreach ($dbMaj as $uKey => $info) {
            if (isset($uniteToRegion[$uKey])) {
                continue;
            }
            arsort($info['regions']);
            $topReg = (string) array_key_first($info['regions']);
            if ($topReg && isset($bucket[$topReg])) {
                $uniteToRegion[$uKey] = $topReg;
                $bucket[$topReg][$uKey] = $info['label'];
            }
        }

        $byRegion = [];
        $grouped = [];
        foreach (self::regions() as $reg) {
            $items = array_map(
                fn (string $u) => ['label' => $u, 'value' => $u],
                array_values($bucket[$reg])
            );
            $groupLabel = $regionNames[$reg] ?? $reg;
            $byRegion[$reg] = [[
                'label' => $groupLabel,
                'items' => $items,
            ]];
            $grouped[] = [
                'label' => $groupLabel,
                'items' => $items,
            ];
        }

        return [
            'grouped' => $grouped,
            'byRegion' => $byRegion,
            'uniteToRegion' => $uniteToRegion,
        ];
    }

    /**
     * Compatibilité : retourne uniquement les groupes DTTIA.
     *
     * @param string[] $dbActifUnites
     */
    public static function unitesDttiaGroupedOptions(array $dbActifUnites = []): array
    {
        $rows = array_map(fn ($u) => ['unite' => $u, 'region' => null, 'total' => 1], $dbActifUnites);
        return self::unitesDttiaParRegionData($rows)['grouped'];
    }

    /**
     * Résout un code grade SPA ('GDD' .. 'CIVIL') à partir d'un militaire.
     */
    public static function resolveGradeSpaCode(?string $typePersonnel, ?int $gradeId, ?string $gradeActuel): string
    {
        if (mb_strtolower(trim((string) $typePersonnel)) === 'civil') {
            return 'CIVIL';
        }

        $clean = mb_strtolower(trim((string) $gradeActuel));
        if ($clean === 'civil' || str_contains($clean, 'civil')) {
            return 'CIVIL';
        }

        if ($gradeId !== null) {
            $gradeIdToSpa = self::configuration()['gradeIdToSpa'] ?? [];
            if (isset($gradeIdToSpa[$gradeId])) {
                return $gradeIdToSpa[$gradeId];
            }
        }

        return self::resolveGradeSpaCodeFromText($gradeActuel, $gradeActuel);
    }

    private static function resolveGradeSpaCodeFromText(?string $codeOrName, ?string $fallbackName = null): string
    {
        $clean = mb_strtolower(trim((string) $codeOrName));
        if ($clean === '' && $fallbackName) {
            $clean = mb_strtolower(trim($fallbackName));
        }
        $alt = mb_strtolower(trim((string) $fallbackName));

        foreach ([$clean, $alt] as $cand) {
            if ($cand === '') {
                continue;
            }
            if ($cand === 'civil' || str_contains($cand, 'civil')) {
                return 'CIVIL';
            }
            $code = match (true) {
                in_array($cand, ['gdd', 'gdv', 'gca', 'gar'], true) || str_contains($cand, 'division') || str_contains($cand, "corps d'armée") || str_contains($cand, "d'armée") => 'GDD',
                in_array($cand, ['gdb', 'gbr'], true) || str_contains($cand, 'brigade') => 'GDB',
                $cand === 'clm' || str_contains($cand, 'colonel-major') || str_contains($cand, 'colonel major') => 'CLM',
                $cand === 'lcl' || str_contains($cand, 'lieutenant-colonel') || str_contains($cand, 'lieutenant colonel') => 'LCL',
                $cand === 'col' || str_contains($cand, 'colonel') => 'COL',
                $cand === 'cdt' || str_contains($cand, 'commandant') => 'CDT',
                $cand === 'cne' || str_contains($cand, 'capitaine') => 'CNE',
                $cand === 'slt' || str_contains($cand, 'sous-lieutenant') || str_contains($cand, 'sous lieutenant') => 'SLT',
                $cand === 'ltn' || str_contains($cand, 'lieutenant') => 'LTN',
                in_array($cand, ['eoa', 'eoa2', 'asp'], true) || str_contains($cand, 'aspirant') || str_contains($cand, 'eleve officier') || str_contains($cand, 'élève officier') => 'EOA',
                $cand === 'acm' || str_contains($cand, 'major') => 'ACM',
                $cand === 'adc' || str_contains($cand, 'adjudant-chef') || str_contains($cand, 'adjudant chef') => 'ADC',
                $cand === 'adj' || str_contains($cand, 'adjudant') => 'ADJ',
                $cand === 'sch' || str_contains($cand, 'sergent-chef') || str_contains($cand, 'sergent chef') => 'SCH',
                $cand === 'sgt' || str_contains($cand, 'sergent') => 'SGT',
                $cand === 'esoa' || str_contains($cand, "sous officier d'active") || str_contains($cand, "sous-officier d'active") => 'ESOA',
                in_array($cand, ['cal', 'cpl', 'cpl-chef'], true) || str_contains($cand, 'caporal') => 'CAL',
                in_array($cand, ['1cl', 'sdt1', 's1', 'sap1', '1°cl'], true) || str_contains($cand, 'soldat 1') || str_contains($cand, '1ère classe') || str_contains($cand, '1ere classe') || str_contains($cand, 'sapeur') => '1CL',
                in_array($cand, ['2cl', 'sdt2', 's2'], true) || str_contains($cand, 'soldat 2') || str_contains($cand, '2ème classe') || str_contains($cand, '2eme classe') => '2CL',
                default => null,
            };
            if ($code !== null) {
                return $code;
            }
        }

        return '2CL';
    }

    /**
     * Normalise un libellé de région pour l'associer à DRTTIA N°1 .. DRTTIA N°8.
     */
    public static function normalizeRegion(?string $region): ?string
    {
        if (!$region) {
            return null;
        }
        if (!array_key_exists($region, self::$regionMemo)) {
            self::$regionMemo[$region] = self::resoudreRegion($region);
        }

        return self::$regionMemo[$region];
    }

    private static function resoudreRegion(string $region): ?string
    {
        $clean = trim($region);
        $regions = self::regions();
        foreach ($regions as $r) {
            if (mb_strtolower($clean) === mb_strtolower($r)) {
                return $r;
            }
        }
        if (preg_match('/(?:drttia|dttia|r[eé]gion(?:\s+militaire)?)\s*(?:n[°o]?\s*)?(\d{1,2})\b/iu', $clean, $m)) {
            return in_array('DRTTIA N°' . (int) $m[1], $regions, true) ? 'DRTTIA N°' . (int) $m[1] : null;
        }
        if (preg_match('/\b(\d{1,2})\s*(?:[eè]re|[eè]me|e)\s*(?:r[eé]gion|rm)\b/iu', $clean, $m)) {
            return in_array('DRTTIA N°' . (int) $m[1], $regions, true) ? 'DRTTIA N°' . (int) $m[1] : null;
        }
        if (preg_match('/^(?:rm|r)\s*[-_°]?\s*(\d{1,2})$/iu', $clean, $m)) {
            return in_array('DRTTIA N°' . (int) $m[1], $regions, true) ? 'DRTTIA N°' . (int) $m[1] : null;
        }

        return null;
    }

    /**
     * Normalise un libellé d'unité pour l'associer à l'une des 41 structures officielles.
     */
    public static function normalizeUnite(?string $unite): ?string
    {
        if (!$unite) {
            return null;
        }
        if (!array_key_exists($unite, self::$uniteMemo)) {
            self::$uniteMemo[$unite] = self::resoudreUnite($unite);
        }

        return self::$uniteMemo[$unite];
    }

    private static function resoudreUnite(string $unite): ?string
    {
        $clean = mb_strtolower(preg_replace('/\s+/u', ' ', trim($unite)));
        $toutes = self::toutesUnites();

        foreach ($toutes as $u) {
            $uClean = mb_strtolower(preg_replace('/\s+/u', ' ', trim($u)));
            if ($clean === $uClean) {
                return $u;
            }
        }

        $aliases = [
            'em/ga' => 'EMGA',
            'embassadeur turquie' => 'MAECI',
            'ambassadeur turquie' => 'MAECI',
            'mscp' => 'MSPC',
            'qg/police militaire' => 'QG POLICE MILITAIRE',
            'ama-snj' => 'AMA SNJ',
            'matcl' => 'MATD',
            'm.a.t.c.l' => 'MATD',
            'm.a.t.d' => 'MATD',
            'dfm/mdac' => 'DFM (MDAC)',
            'presidence de la republique' => 'PRESIDENCE',
            'présidence de la république' => 'PRESIDENCE',
            'ecole de guerre bko' => 'ECOLE DE GUERRE',
            'école de guerre bko' => 'ECOLE DE GUERRE',
            'eso/banankoro' => 'ESO',
            'emat' => 'EMAT PRM',
        ];
        if (isset($aliases[$clean]) && in_array($aliases[$clean], $toutes, true)) {
            return $aliases[$clean];
        }

        // Correspondance tolérante sur apostrophes / ponctuation finale / barres / tirets
        $stripPunct = fn (string $s) => str_replace(['’', '\'', '.', '/', '-', ' '], ['', '', '', '', '', ''], mb_strtolower($s));
        $cleanStripped = $stripPunct($clean);
        foreach ($toutes as $u) {
            if ($cleanStripped === $stripPunct($u)) {
                return $u;
            }
        }

        return null;
    }
}
