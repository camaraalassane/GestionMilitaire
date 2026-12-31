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
            $tableaux = self::TABLEAUX_UNITES;

            if (Schema::hasTable('regions') && Schema::hasTable('unites')) {
                $db = DB::table('regions')->orderBy('ordre')->orderBy('code')->pluck('code')->all();
                if ($db) {
                    $regions = $db;
                }

                $rows = DB::table('unites')->whereNotNull('tableau_spa')->orderBy('id')->get(['nom', 'tableau_spa']);
                if ($rows->isNotEmpty()) {
                    foreach ($tableaux as $key => $officielles) {
                        $noms = $rows->where('tableau_spa', $key)->pluck('nom')->all();
                        // Ordre officiel d'abord, puis les unités ajoutées.
                        $tableaux[$key] = array_values(array_merge(
                            array_intersect($officielles, $noms),
                            array_diff($noms, $officielles)
                        ));
                    }
                }
            }

            return ['regions' => $regions, 'tableaux' => $tableaux];
        });
    }

    /**
     * Retourne la liste plate de toutes les unités (41 structures).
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
        if (!empty($extrasClean)) {
            $out[] = [
                'label' => 'Autres positions de détachement existantes',
                'items' => $extrasClean,
            ];
        }

        return $out;
    }

    /**
     * Positions réservées au statut « stage » (séparées de « formation »).
     */
    public static function unitesStageGroupedOptions(): array
    {
        return [[
            'label' => 'Positions de Stage',
            'items' => [
                ['label' => "STAGE A L'EXTERIEUR DU MALI", 'value' => "STAGE A L'EXTERIEUR DU MALI"],
                ['label' => "STAGE A L'INTERIEUR DU MALI", 'value' => "STAGE A L'INTERIEUR DU MALI"],
            ],
        ]];
    }

    /**
     * Écoles et centres réservés au statut « formation » (séparés de « stage »).
     */
    public static function unitesFormationGroupedOptions(): array
    {
        return [[
            'label' => 'Écoles & Centres de Formation',
            'items' => [
                ['label' => 'ECOLE DE GUERRE', 'value' => 'ECOLE DE GUERRE'],
                ['label' => 'EAO', 'value' => 'EAO'],
                ['label' => 'EMIA', 'value' => 'EMIA'],
                ['label' => 'ESO', 'value' => 'ESO'],
                ['label' => 'PMK', 'value' => 'PMK'],
            ],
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
        $excluded = [];
        foreach (['B', 'B1', 'B3'] as $k) {
            foreach (self::tableauxUnites()[$k] as $u) {
                $excluded[mb_strtolower(trim($u))] = true;
            }
        }
        foreach (["STAGE A L'EXTERIEUR DU MALI", "STAGE A L'INTERIEUR DU MALI"] as $s) {
            $excluded[mb_strtolower(trim($s))] = true;
        }

        // Référentiel canonique des unités propres à chaque DRTTIA
        $canonicalByRegion = [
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
            $byId = match ($gradeId) {
                18, 19, 20 => 'GDD',
                17 => 'GDB',
                16 => 'CLM',
                15 => 'COL',
                14 => 'LCL',
                13 => 'CDT',
                12 => 'CNE',
                11 => 'LTN',
                10 => 'SLT',
                22, 24, 27 => 'EOA',
                9 => 'ACM',
                8 => 'ADC',
                7 => 'ADJ',
                6 => 'SCH',
                5 => 'SGT',
                23 => 'ESOA',
                3, 4 => 'CAL',
                2, 26 => '1CL',
                1 => '2CL',
                default => null,
            };
            if ($byId !== null) {
                return $byId;
            }
        }

        return match (true) {
            in_array($clean, ['gdd', 'gdv', 'gca', 'gar'], true) || str_contains($clean, 'division') || str_contains($clean, 'corps d\'armée') || str_contains($clean, 'd\'armée') => 'GDD',
            in_array($clean, ['gdb', 'gbr'], true) || str_contains($clean, 'brigade') => 'GDB',
            $clean === 'clm' || str_contains($clean, 'colonel-major') || str_contains($clean, 'colonel major') => 'CLM',
            $clean === 'lcl' || str_contains($clean, 'lieutenant-colonel') || str_contains($clean, 'lieutenant colonel') => 'LCL',
            $clean === 'col' || str_contains($clean, 'colonel') => 'COL',
            $clean === 'cdt' || str_contains($clean, 'commandant') => 'CDT',
            $clean === 'cne' || str_contains($clean, 'capitaine') => 'CNE',
            $clean === 'slt' || str_contains($clean, 'sous-lieutenant') || str_contains($clean, 'sous lieutenant') => 'SLT',
            $clean === 'ltn' || str_contains($clean, 'lieutenant') => 'LTN',
            in_array($clean, ['eoa', 'eoa2', 'asp'], true) || str_contains($clean, 'aspirant') || str_contains($clean, 'eleve officier') || str_contains($clean, 'élève officier') => 'EOA',
            $clean === 'acm' || str_contains($clean, 'major') => 'ACM',
            $clean === 'adc' || str_contains($clean, 'adjudant-chef') || str_contains($clean, 'adjudant chef') => 'ADC',
            $clean === 'adj' || str_contains($clean, 'adjudant') => 'ADJ',
            $clean === 'sch' || str_contains($clean, 'sergent-chef') || str_contains($clean, 'sergent chef') => 'SCH',
            $clean === 'sgt' || str_contains($clean, 'sergent') => 'SGT',
            $clean === 'esoa' || str_contains($clean, 'sous officier d\'active') || str_contains($clean, 'sous-officier d\'active') => 'ESOA',
            in_array($clean, ['cal', 'cpl', 'cpl-chef'], true) || str_contains($clean, 'caporal') => 'CAL',
            in_array($clean, ['1cl', 'sdt1', 's1', 'sap1', '1°cl'], true) || str_contains($clean, 'soldat 1') || str_contains($clean, '1ère classe') || str_contains($clean, '1ere classe') || str_contains($clean, 'sapeur') => '1CL',
            default => '2CL',
        };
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
        foreach (self::toutesUnites() as $u) {
            $uClean = mb_strtolower(preg_replace('/\s+/u', ' ', trim($u)));
            if ($clean === $uClean) {
                return $u;
            }
        }
        // Correspondance tolérante sur apostrophes / ponctuation finale
        $stripPunct = fn (string $s) => str_replace(['’', '\'', '.', ' '], ['', '', '', ''], mb_strtolower($s));
        $cleanStripped = $stripPunct($clean);
        foreach (self::toutesUnites() as $u) {
            if ($cleanStripped === $stripPunct($u)) {
                return $u;
            }
        }

        return null;
    }
}
