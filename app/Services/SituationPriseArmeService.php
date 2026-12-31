<?php

namespace App\Services;

use App\Models\Militaire;
use App\Models\RegistreOperationnel;
use App\Support\SpaReferentiel;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SituationPriseArmeService
{
    private const MOIS_FR = [
        1 => 'Janvier',
        2 => 'Février',
        3 => 'Mars',
        4 => 'Avril',
        5 => 'Mai',
        6 => 'Juin',
        7 => 'Juillet',
        8 => 'Août',
        9 => 'Septembre',
        10 => 'Octobre',
        11 => 'Novembre',
        12 => 'Décembre',
    ];

    /**
     * Charge la liste minimale des militaires en mémoire pour tous les calculs SPA.
     */
    private function chargerMilitairesBase(?array $statuts = null): Collection
    {
        $cols = [
            'id', 'uuid', 'matricule', 'nom', 'prenom',
            'grade_id', 'grade_actuel', 'sexe', 'statut',
            'region', 'unite', 'date_naissance', 'date_entree_service',
            'date_deces', 'circonstances_deces', 'motif_radiation',
            'position_actuelle', 'created_at', 'updated_at',
        ];
        if (Schema::hasColumn('militaires', 'type_personnel')) {
            $cols[] = 'type_personnel';
        }
        if (Schema::hasColumn('militaires', 'date_radiation')) {
            $cols[] = 'date_radiation';
        }

        return Militaire::query()->select($cols)
            ->when($statuts, fn ($q) => $q->whereIn('statut', $statuts))
            ->get();
    }

    /**
     * Vérifie si un statut compte comme présent en activité dans la SPA.
     */
    public static function estStatutSpaActif(?string $statut): bool
    {
        return in_array(mb_strtolower(trim((string) $statut)), SpaReferentiel::STATUTS_SPA_ACTIFS, true);
    }

    /**
     * Vérifie si un statut correspond à un décès.
     */
    public static function estDecede(?string $statut): bool
    {
        $s = mb_strtolower(trim((string) $statut));
        return str_starts_with($s, 'déc') || str_starts_with($s, 'dec') || str_starts_with($s, 'mort');
    }

    /**
     * Vérifie si un statut correspond à une radiation.
     */
    public static function estRadie(?string $statut): bool
    {
        $s = mb_strtolower(trim((string) $statut));
        return in_array($s, SpaReferentiel::STATUTS_RADIATION, true) || str_starts_with($s, 'radi');
    }

    /**
     * Vérifie si le sexe correspond au personnel féminin.
     */
    public static function estFeminin(?string $sexe): bool
    {
        $s = mb_strtolower(trim((string) $sexe));
        return in_array($s, ['f', 'féminin', 'feminin', 'femme', 'female'], true);
    }

    /**
     * Calcule toutes les données SPA (Tableau A, Tableaux B/B1/B2/B3, Féminin, Évolution, Variation, Stats).
     * Inclut les structures "cards" avec décompte H / D par grade pour affichage en cartes.
     */
    public function calculerDonneesSPA(?int $annee = null, ?string $regionFilter = null): array
    {
        $annee = $annee ?: (int) now()->year;
        $regionFilterNorm = $regionFilter ? ($regionFilter === '__SANS_REGION__' ? '__SANS_REGION__' : SpaReferentiel::normalizeRegion($regionFilter)) : null;
        $v = Militaire::getCacheVersion();
        $cacheKey = "v{$v}:spa:complet:{$annee}:" . ($regionFilterNorm ?: 'ALL');

        return Cache::remember($cacheKey, 1800, function () use ($annee, $regionFilterNorm) {
            $militaires = $this->chargerMilitairesBase();

            $regions = SpaReferentiel::regions();
            $gradesSpa = SpaReferentiel::GRADES_SPA;
            $gradesMilitaires = SpaReferentiel::GRADES_MILITAIRES_SPA;
            $tableauxDef = SpaReferentiel::tableauxUnites();

            // 1. Initialisation Tableau "A" (SPA par DRTTIA) + Cartes H/D
            $tableauA = [];
            foreach ($gradesSpa as $g) {
                $tableauA[$g] = ['total' => 0, 'sans_region' => 0];
                foreach ($regions as $r) {
                    $tableauA[$g][$r] = 0;
                }
            }
            $totauxTableauA = ['total' => 0, 'sans_region' => 0];
            foreach ($regions as $r) {
                $totauxTableauA[$r] = 0;
            }

            $initCardGrades = function (array $gradeList): array {
                $res = [];
                foreach ($gradeList as $g) {
                    $res[$g] = ['total' => 0, 'h' => 0, 'd' => 0];
                }
                return $res;
            };

            $regionCards = [];
            foreach ($regions as $idx => $r) {
                $regionCards[$r] = [
                    'code' => 'R' . ($idx + 1),
                    'nom' => $r,
                    'region_key' => $r,
                    'total' => 0,
                    'total_h' => 0,
                    'total_d' => 0,
                    'grades' => $initCardGrades($gradesSpa),
                ];
            }
            $regionCards['__SANS_REGION__'] = [
                'code' => 'HORS',
                'nom' => 'Non rattachés (Sans DRTTIA)',
                'region_key' => '__SANS_REGION__',
                'total' => 0,
                'total_h' => 0,
                'total_d' => 0,
                'grades' => $initCardGrades($gradesSpa),
            ];

            // 2. Initialisation Tableaux B, B2, B1, B3 + Cartes H/D par unité
            $tableauxB = [];
            $totauxTableauxB = [];
            $unitesCards = [];
            foreach ($tableauxDef as $tabKey => $unites) {
                $tableauxB[$tabKey] = [];
                $totauxTableauxB[$tabKey] = [];
                $unitesCards[$tabKey] = [];
                foreach ($gradesMilitaires as $g) {
                    $tableauxB[$tabKey][$g] = [];
                    foreach ($unites as $u) {
                        $tableauxB[$tabKey][$g][$u] = 0;
                    }
                }
                foreach ($unites as $u) {
                    $totauxTableauxB[$tabKey][$u] = 0;
                    $unitesCards[$tabKey][$u] = [
                        'code' => $tabKey,
                        'nom' => $u,
                        'total' => 0,
                        'total_h' => 0,
                        'total_d' => 0,
                        'grades' => $initCardGrades($gradesSpa),
                    ];
                }
            }

            // 3. Initialisation État Personnel Féminin + Cartes par région
            $feminin = [];
            foreach ($gradesMilitaires as $g) {
                $feminin[$g] = ['total' => 0];
                foreach ($regions as $r) {
                    $feminin[$g][$r] = 0;
                }
            }
            $totauxFeminin = ['total' => 0];
            foreach ($regions as $r) {
                $totauxFeminin[$r] = 0;
            }
            $femininCards = [];
            foreach ($regions as $idx => $r) {
                $femininCards[$r] = [
                    'code' => 'R' . ($idx + 1),
                    'nom' => $r,
                    'region_key' => $r,
                    'total' => 0,
                    'grades' => array_fill_keys($gradesMilitaires, 0),
                ];
            }
            $femininCards['__SANS_REGION__'] = [
                'code' => 'HORS',
                'nom' => 'Non rattachées (Sans DRTTIA)',
                'region_key' => '__SANS_REGION__',
                'total' => 0,
                'grades' => array_fill_keys($gradesMilitaires, 0),
            ];

            // Stats globales
            $totalActifsSpa = 0;
            $totalHommes = 0;
            $totalDames = 0;
            $totalCivils = 0;
            $totalDetachesUnites = 0;
            $totalDecedes = 0;
            $totalRadies = 0;
            $totalDeserteurs = 0;
            $totalRetraites = 0;
            $catCounts = [
                'gen' => 0,
                'sup' => 0,
                'sub' => 0,
                'so' => 0,
                'mdr' => 0,
                'civil' => 0,
            ];

            foreach ($militaires as $m) {
                $statut = $m->statut ?? '';

                if (self::estDecede($statut)) {
                    $totalDecedes++;
                } elseif (self::estRadie($statut)) {
                    $totalRadies++;
                } elseif (mb_strtolower(trim($statut)) === 'déserteur' || mb_strtolower(trim($statut)) === 'deserteur') {
                    $totalDeserteurs++;
                } elseif (str_starts_with(mb_strtolower(trim($statut)), 'retrait')) {
                    $totalRetraites++;
                }

                if (!self::estStatutSpaActif($statut)) {
                    continue;
                }

                $totalActifsSpa++;
                $isFemme = self::estFeminin($m->sexe);
                $genderKey = $isFemme ? 'd' : 'h';
                if ($isFemme) {
                    $totalDames++;
                } else {
                    $totalHommes++;
                }

                $typePers = $m->getAttribute('type_personnel') ?? 'militaire';

                $gradeCode = SpaReferentiel::resolveGradeSpaCode($typePers, $m->grade_id ? (int) $m->grade_id : null, $m->grade_actuel);
                if ($gradeCode === 'CIVIL') {
                    $totalCivils++;
                    $catCounts['civil']++;
                } elseif (in_array($gradeCode, ['GDD', 'GDB'], true)) {
                    $catCounts['gen']++;
                } elseif (in_array($gradeCode, ['CLM', 'COL', 'LCL', 'CDT'], true)) {
                    $catCounts['sup']++;
                } elseif (in_array($gradeCode, ['CNE', 'LTN', 'SLT', 'EOA'], true)) {
                    $catCounts['sub']++;
                } elseif (in_array($gradeCode, SpaReferentiel::GRADES_SOUS_OFFICIERS, true)) {
                    $catCounts['so']++;
                } else {
                    $catCounts['mdr']++;
                }

                $regionNorm = SpaReferentiel::normalizeRegion($m->region);
                $uniteNorm = SpaReferentiel::normalizeUnite($m->unite);
                $rCardKey = $regionNorm ?? '__SANS_REGION__';

                // Remplissage Tableau A + Cartes Régions
                $tableauA[$gradeCode]['total']++;
                $totauxTableauA['total']++;
                if ($regionNorm !== null) {
                    $tableauA[$gradeCode][$regionNorm]++;
                    $totauxTableauA[$regionNorm]++;
                } else {
                    $tableauA[$gradeCode]['sans_region']++;
                    $totauxTableauA['sans_region']++;
                }

                $regionCards[$rCardKey]['total']++;
                $regionCards[$rCardKey]['total_' . $genderKey]++;
                $regionCards[$rCardKey]['grades'][$gradeCode]['total']++;
                $regionCards[$rCardKey]['grades'][$gradeCode][$genderKey]++;

                // Remplissage État Personnel Féminin + Cartes Féminin
                if ($isFemme && $gradeCode !== 'CIVIL') {
                    $feminin[$gradeCode]['total']++;
                    $totauxFeminin['total']++;
                    if ($regionNorm !== null) {
                        $feminin[$gradeCode][$regionNorm]++;
                        $totauxFeminin[$regionNorm]++;
                    }
                    $femininCards[$rCardKey]['total']++;
                    $femininCards[$rCardKey]['grades'][$gradeCode]++;
                }

                // Remplissage Tableaux B / B1 / B2 / B3 + Cartes Unités
                if ($uniteNorm !== null) {
                    $totalDetachesUnites++;
                    foreach ($tableauxDef as $tabKey => $unitesList) {
                        if (in_array($uniteNorm, $unitesList, true)) {
                            if ($gradeCode !== 'CIVIL') {
                                $tableauxB[$tabKey][$gradeCode][$uniteNorm]++;
                                $totauxTableauxB[$tabKey][$uniteNorm]++;
                            }
                            $unitesCards[$tabKey][$uniteNorm]['total']++;
                            $unitesCards[$tabKey][$uniteNorm]['total_' . $genderKey]++;
                            $unitesCards[$tabKey][$uniteNorm]['grades'][$gradeCode]['total']++;
                            $unitesCards[$tabKey][$uniteNorm]['grades'][$gradeCode][$genderKey]++;
                            break;
                        }
                    }
                }
            }

            if ($regionCards['__SANS_REGION__']['total'] === 0) {
                unset($regionCards['__SANS_REGION__']);
            }
            if ($femininCards['__SANS_REGION__']['total'] === 0) {
                unset($femininCards['__SANS_REGION__']);
            }

            // Récapitulatif OFF / S/OFF / MDR / Civil / TOTAL
            $recapOff = 0;
            foreach (SpaReferentiel::GRADES_OFFICIERS as $g) {
                $recapOff += $tableauA[$g]['total'];
            }
            $recapSoff = 0;
            foreach (SpaReferentiel::GRADES_SOUS_OFFICIERS as $g) {
                $recapSoff += $tableauA[$g]['total'];
            }
            $recapMdr = 0;
            foreach (SpaReferentiel::GRADES_MDR as $g) {
                $recapMdr += $tableauA[$g]['total'];
            }
            $recapCivil = $tableauA['CIVIL']['total'];
            $recapTotal = $recapOff + $recapSoff + $recapMdr + $recapCivil;

            $recapitulatif = [
                'OFF' => $recapOff,
                'S/OFF' => $recapSoff,
                'MDR' => $recapMdr,
                'Civil' => $recapCivil,
                'TOTAL' => $recapTotal,
            ];

            // 4. Tableau d'Évolution (filtrable par région DRTTIA si demandée)
            $militairesEvolution = $militaires;
            if ($regionFilterNorm !== null) {
                $militairesEvolution = $militaires->filter(function ($m) use ($regionFilterNorm) {
                    $r = SpaReferentiel::normalizeRegion($m->region);
                    return $regionFilterNorm === '__SANS_REGION__' ? $r === null : $r === $regionFilterNorm;
                })->values();
            }
            $evolution = $this->calculerEvolutionMensuelle($militairesEvolution, $annee);

            // 5. Tableau de Variation (par catégorie & par mois)
            $variation = $this->calculerTableauVariation($evolution);

            // 6. Comptages des registres opérationnels
            $regCounts = $this->compterRegistresOperationnels($militaires);

            $unitesCardsByTab = [];
            foreach ($unitesCards as $tabKey => $map) {
                $unitesCardsByTab[$tabKey] = array_values($map);
            }

            return [
                'annee' => $annee,
                'region_filter' => $regionFilterNorm,
                'stats' => [
                    'total_spa' => $totalActifsSpa,
                    'total_hommes' => $totalHommes,
                    'total_dames' => $totalDames,
                    'total_civils' => $totalCivils,
                    'total_detaches' => $totalDetachesUnites,
                    'total_sans_region' => $totauxTableauA['sans_region'],
                    'total_decedes' => $regCounts['decedes'],
                    'total_radies' => $totalRadies,
                    'total_deserteurs' => $regCounts['deserteurs'],
                    'total_disparus' => $regCounts['disparus'],
                    'total_blesses' => $regCounts['blesses'],
                    'total_captifs' => $regCounts['captifs'],
                    'total_retraites' => $totalRetraites,
                    'categories' => $catCounts,
                    'recapitulatif' => $recapitulatif,
                ],
                'tableauA' => [
                    'rows' => $tableauA,
                    'totaux' => $totauxTableauA,
                    'recapitulatif' => $recapitulatif,
                    'cards' => array_values($regionCards),
                ],
                'tableauxB' => [
                    'rows' => $tableauxB,
                    'totaux' => $totauxTableauxB,
                    'cards' => $unitesCardsByTab,
                ],
                'feminin' => [
                    'rows' => $feminin,
                    'totaux' => $totauxFeminin,
                    'cards' => array_values($femininCards),
                ],
                'evolution' => $evolution,
                'variation' => $variation,
            ];
        });
    }

    /**
     * Calcule le Tableau d'Évolution des effectifs mois par mois pour une année.
     * Pour chaque mois : Effectif Initial, Gain (entrées), Perte (décès + radiation), Total.
     */
    private function calculerEvolutionMensuelle(Collection $militaires, int $annee): array
    {
        $gradesSpa = SpaReferentiel::GRADES_SPA;

        // Pré-calcul de la cohorte : actifs/formation/stage + décédés + radiés
        $cohorte = [];
        foreach ($militaires as $m) {
            $statut = $m->statut ?? '';
            $isActif = self::estStatutSpaActif($statut);
            $isDecede = self::estDecede($statut);
            $isRadie = self::estRadie($statut);

            if (!$isActif && !$isDecede && !$isRadie) {
                continue;
            }

            $typePers = $m->getAttribute('type_personnel') ?? 'militaire';
            $gradeCode = SpaReferentiel::resolveGradeSpaCode($typePers, $m->grade_id ? (int) $m->grade_id : null, $m->grade_actuel);

            $jour = fn ($date) => $date ? substr((string) $date, 0, 10) : null;

            $entryDate = $jour($m->getRawOriginal('date_entree_service') ?: $m->getRawOriginal('created_at')) ?? '2000-01-01';

            $lossType = null;
            $lossDate = null;
            if ($isDecede) {
                $lossType = 'deces';
                $lossDate = $jour($m->getRawOriginal('date_deces') ?: $m->getRawOriginal('updated_at'));
            } elseif ($isRadie) {
                $lossType = 'radiation';
                $lossDate = $jour($m->getAttributes()['date_radiation'] ?? $m->getRawOriginal('updated_at'));
            }

            $cohorte[] = [
                'id' => $m->id,
                'grade' => $gradeCode,
                'entry' => $entryDate,
                'lossType' => $lossType,
                'lossDate' => $lossDate,
            ];
        }

        $moisData = [];
        for ($mois = 1; $mois <= 12; $mois++) {
            $start = sprintf('%04d-%02d-01', $annee, $mois);
            $end = sprintf('%04d-%02d-31', $annee, $mois);

            $rows = [];
            foreach ($gradesSpa as $g) {
                $rows[$g] = [
                    'initial' => 0,
                    'gain' => 0,
                    'perte' => 0,
                    'perte_deces' => 0,
                    'perte_radiation' => 0,
                    'total' => 0,
                ];
            }

            $totaux = [
                'initial' => 0,
                'gain' => 0,
                'perte' => 0,
                'perte_deces' => 0,
                'perte_radiation' => 0,
                'total' => 0,
            ];

            foreach ($cohorte as $item) {
                $g = $item['grade'];
                $entry = $item['entry'];
                $lossType = $item['lossType'];
                $lossDate = $item['lossDate'];

                // Présent avant le début du mois et non perdu avant le début du mois
                $wasPresentBefore = $entry < $start && ($lossType === null || $lossDate === null || $lossDate >= $start);
                if ($wasPresentBefore) {
                    $rows[$g]['initial']++;
                    $totaux['initial']++;
                }

                // Entré durant ce mois
                if ($entry >= $start && $entry <= $end) {
                    $rows[$g]['gain']++;
                    $totaux['gain']++;
                }

                // Perdu par décès ou radiation durant ce mois
                if ($lossType !== null && $lossDate !== null && $lossDate >= $start && $lossDate <= $end) {
                    $rows[$g]['perte']++;
                    $totaux['perte']++;
                    if ($lossType === 'deces') {
                        $rows[$g]['perte_deces']++;
                        $totaux['perte_deces']++;
                    } else {
                        $rows[$g]['perte_radiation']++;
                        $totaux['perte_radiation']++;
                    }
                }
            }

            foreach ($gradesSpa as $g) {
                $rows[$g]['total'] = ($rows[$g]['initial'] + $rows[$g]['gain']) - $rows[$g]['perte'];
            }
            $totaux['total'] = ($totaux['initial'] + $totaux['gain']) - $totaux['perte'];

            $moisData[] = [
                'mois' => $mois,
                'label' => self::MOIS_FR[$mois] . ' ' . $annee,
                'label_court' => self::MOIS_FR[$mois],
                'rows' => $rows,
                'totaux' => $totaux,
            ];
        }

        return [
            'annee' => $annee,
            'mois' => $moisData,
        ];
    }

    /**
     * Calcule le Tableau de Variation à partir de l'Évolution mensuelle.
     */
    private function calculerTableauVariation(array $evolution): array
    {
        $categories = [
            'Officier' => SpaReferentiel::GRADES_OFFICIERS,
            'Sous-Officier' => SpaReferentiel::GRADES_SOUS_OFFICIERS,
            'Militaire du rang' => SpaReferentiel::GRADES_MDR,
            'Personnel Civil' => ['CIVIL'],
        ];

        $moisList = $evolution['mois'] ?? [];
        $lignes = [];

        foreach ($categories as $catNom => $gradeCodes) {
            $parMois = [];
            $gainTotal = 0;
            $perteTotal = 0;
            $perteDecesTotal = 0;
            $perteRadiationTotal = 0;

            foreach ($moisList as $m) {
                $totMois = 0;
                foreach ($gradeCodes as $gc) {
                    $totMois += (int) ($m['rows'][$gc]['total'] ?? 0);
                    $gainTotal += (int) ($m['rows'][$gc]['gain'] ?? 0);
                    $perteTotal += (int) ($m['rows'][$gc]['perte'] ?? 0);
                    $perteDecesTotal += (int) ($m['rows'][$gc]['perte_deces'] ?? 0);
                    $perteRadiationTotal += (int) ($m['rows'][$gc]['perte_radiation'] ?? 0);
                }
                $parMois[$m['mois']] = $totMois;
            }

            $effectifDebut = 0;
            foreach ($gradeCodes as $gc) {
                $effectifDebut += (int) ($moisList[0]['rows'][$gc]['initial'] ?? 0);
            }
            $effectifFin = $parMois[12] ?? ($parMois[count($moisList)] ?? 0);
            $taux = $effectifDebut > 0 ? round((($effectifFin - $effectifDebut) / $effectifDebut) * 100, 2) : 0.0;

            $lignes[$catNom] = [
                'categorie' => $catNom,
                'initial_janvier' => $effectifDebut,
                'gain' => $gainTotal,
                'perte' => $perteTotal,
                'perte_deces' => $perteDecesTotal,
                'perte_radiation' => $perteRadiationTotal,
                'par_mois' => $parMois,
                'final_decembre' => $effectifFin,
                'taux_variation' => $taux,
            ];
        }

        // Ligne Total
        $totalParMois = [];
        foreach ($moisList as $m) {
            $sum = 0;
            foreach ($lignes as $l) {
                $sum += $l['par_mois'][$m['mois']] ?? 0;
            }
            $totalParMois[$m['mois']] = $sum;
        }
        $initTot = array_sum(array_column($lignes, 'initial_janvier'));
        $finTot = $totalParMois[12] ?? 0;

        $lignes['Total'] = [
            'categorie' => 'Total',
            'initial_janvier' => $initTot,
            'gain' => array_sum(array_column($lignes, 'gain')),
            'perte' => array_sum(array_column($lignes, 'perte')),
            'perte_deces' => array_sum(array_column($lignes, 'perte_deces')),
            'perte_radiation' => array_sum(array_column($lignes, 'perte_radiation')),
            'par_mois' => $totalParMois,
            'final_decembre' => $finTot,
            'taux_variation' => $initTot > 0 ? round((($finTot - $initTot) / $initTot) * 100, 2) : 0.0,
        ];

        return array_values($lignes);
    }

    /**
     * Compte les éléments de chaque registre opérationnel (table + fiches militaires décédées/déserteurs).
     */
    private function compterRegistresOperationnels(Collection $militaires): array
    {
        $counts = [
            'disparus' => 0,
            'blesses' => 0,
            'decedes' => 0,
            'deserteurs' => 0,
            'captifs' => 0,
        ];

        $decedesMilitaireIdsDansRegistre = [];
        $deserteursMilitaireIdsDansRegistre = [];

        if (Schema::hasTable('registres_operationnels')) {
            $regs = RegistreOperationnel::all(['id', 'type_registre_code', 'militaire_id']);
            foreach ($regs as $r) {
                match ((int) $r->type_registre_code) {
                    RegistreOperationnel::TYPE_DISPARU => $counts['disparus']++,
                    RegistreOperationnel::TYPE_BLESSE => $counts['blesses']++,
                    RegistreOperationnel::TYPE_DECEDE => (function () use (&$counts, &$decedesMilitaireIdsDansRegistre, $r) {
                        $counts['decedes']++;
                        if ($r->militaire_id) {
                            $decedesMilitaireIdsDansRegistre[$r->militaire_id] = true;
                        }
                    })(),
                    RegistreOperationnel::TYPE_DESERTION => (function () use (&$counts, &$deserteursMilitaireIdsDansRegistre, $r) {
                        $counts['deserteurs']++;
                        if ($r->militaire_id) {
                            $deserteursMilitaireIdsDansRegistre[$r->militaire_id] = true;
                        }
                    })(),
                    RegistreOperationnel::TYPE_CAPTIVITE => $counts['captifs']++,
                    default => null,
                };
            }
        }

        foreach ($militaires as $m) {
            if (self::estDecede($m->statut) && !isset($decedesMilitaireIdsDansRegistre[$m->id])) {
                $counts['decedes']++;
            }
            $st = mb_strtolower(trim((string) $m->statut));
            $pos = mb_strtolower(trim((string) $m->position_actuelle));
            $estDeserteur = ($st === 'déserteur' || $st === 'deserteur')
                || ((str_contains($pos, 'désert') || str_contains($pos, 'desert')) && !preg_match('/r[eéè]int[eéè]gr/iu', $pos));
            if ($estDeserteur && !isset($deserteursMilitaireIdsDansRegistre[$m->id])) {
                $counts['deserteurs']++;
            }
        }

        return $counts;
    }

    /**
     * Retourne la liste complète des entrées des registres (avec fusion automatique des décédés & déserteurs de `militaires`).
     */
    public function listerRegistres(?int $typeCode = null): array
    {
        $items = [];
        $linkedMilitaireIdsByType = [];

        if (Schema::hasTable('registres_operationnels')) {
            $query = RegistreOperationnel::query()
                ->with('militaire:id,uuid,matricule')
                ->orderBy('type_registre_code')
                ->orderBy('numero_ordre')
                ->orderBy('id');

            if ($typeCode !== null) {
                $query->where('type_registre_code', $typeCode);
            }

            foreach ($query->get() as $r) {
                if ($r->militaire_id) {
                    $linkedMilitaireIdsByType[(int) $r->type_registre_code][$r->militaire_id] = true;
                }
                $items[] = [
                    'id' => $r->id,
                    'source' => 'registre',
                    'type_registre_code' => (int) $r->type_registre_code,
                    'numero_ordre' => $r->numero_ordre,
                    'militaire_id' => $r->militaire_id,
                    'militaire_uuid' => $r->militaire?->uuid,
                    'matricule' => $r->matricule,
                    'prenom' => $r->prenom,
                    'nom' => $r->nom,
                    'grade' => $r->grade,
                    'date_naissance' => $r->date_naissance?->format('Y-m-d'),
                    'date_incorporation' => $r->date_incorporation?->format('Y-m-d'),
                    'corps_ou_arme' => $r->corps_ou_arme,
                    'unite' => $r->unite,
                    'region' => $r->region,
                    'operation' => $r->operation,
                    'service_commande' => $r->service_commande,
                    'date_engagement' => $r->date_engagement?->format('Y-m-d'),
                    'date_evenement' => $r->date_evenement?->format('Y-m-d'),
                    'date_avis_recherche' => $r->date_avis_recherche?->format('Y-m-d'),
                    'circonstances' => $r->circonstances,
                    'lieu' => $r->lieu,
                    'avis_medecin' => $r->avis_medecin,
                    'observations' => $r->observations,
                ];
            }
        }

        // Fusion automatique des militaires au statut 'décédé' (Type 3) et 'déserteur' / position 'En désertion' (Type 4)
        $militaires = Militaire::query()
            ->select([
                'id', 'uuid', 'matricule', 'nom', 'prenom',
                'grade_id', 'grade_actuel', 'sexe', 'statut',
                'region', 'unite', 'date_naissance', 'date_entree_service',
                'date_deces', 'circonstances_deces', 'motif_radiation',
                'position_actuelle', 'created_at', 'updated_at',
            ])
            ->where(function ($q) {
                $q->whereRaw("LOWER(TRIM(COALESCE(statut, ''))) IN ('décédé', 'decede', 'déserteur', 'deserteur')")
                  ->orWhereRaw("LOWER(TRIM(COALESCE(statut, ''))) LIKE 'd%c%d%'")
                  ->orWhereRaw("LOWER(TRIM(COALESCE(statut, ''))) LIKE 'mort%'")
                  ->orWhereRaw("LOWER(TRIM(COALESCE(position_actuelle, ''))) LIKE '%désert%'")
                  ->orWhereRaw("LOWER(TRIM(COALESCE(position_actuelle, ''))) LIKE '%desert%'");
            })
            ->get();
        foreach ($militaires as $m) {
            if (($typeCode === null || $typeCode === RegistreOperationnel::TYPE_DECEDE)
                && self::estDecede($m->statut)
                && empty($linkedMilitaireIdsByType[RegistreOperationnel::TYPE_DECEDE][$m->id])
            ) {
                $items[] = [
                    'id' => 'mil_dec_' . $m->id,
                    'source' => 'militaire',
                    'type_registre_code' => RegistreOperationnel::TYPE_DECEDE,
                    'numero_ordre' => null,
                    'militaire_id' => $m->id,
                    'militaire_uuid' => $m->uuid,
                    'matricule' => $m->matricule,
                    'prenom' => $m->prenom,
                    'nom' => $m->nom,
                    'grade' => $m->grade_actuel ?: 'CIVIL',
                    'date_naissance' => $m->date_naissance?->format('Y-m-d'),
                    'date_incorporation' => $m->date_entree_service?->format('Y-m-d'),
                    'corps_ou_arme' => $m->unite,
                    'unite' => $m->unite,
                    'region' => $m->region,
                    'operation' => null,
                    'service_commande' => null,
                    'date_engagement' => null,
                    'date_evenement' => $m->date_deces?->format('Y-m-d'),
                    'date_avis_recherche' => null,
                    'circonstances' => $m->circonstances_deces,
                    'lieu' => null,
                    'avis_medecin' => null,
                    'observations' => 'Synchronisé depuis fiche personnel',
                ];
            }

            $st = mb_strtolower(trim((string) $m->statut));
            $pos = mb_strtolower(trim((string) $m->position_actuelle));
            $estDeserteur = ($st === 'déserteur' || $st === 'deserteur')
                || ((str_contains($pos, 'désert') || str_contains($pos, 'desert')) && !preg_match('/r[eéè]int[eéè]gr/iu', $pos));
            if (($typeCode === null || $typeCode === RegistreOperationnel::TYPE_DESERTION)
                && $estDeserteur
                && empty($linkedMilitaireIdsByType[RegistreOperationnel::TYPE_DESERTION][$m->id])
            ) {
                $items[] = [
                    'id' => 'mil_des_' . $m->id,
                    'source' => 'militaire',
                    'type_registre_code' => RegistreOperationnel::TYPE_DESERTION,
                    'numero_ordre' => null,
                    'militaire_id' => $m->id,
                    'militaire_uuid' => $m->uuid,
                    'matricule' => $m->matricule,
                    'prenom' => $m->prenom,
                    'nom' => $m->nom,
                    'grade' => $m->grade_actuel ?: 'CIVIL',
                    'date_naissance' => $m->date_naissance?->format('Y-m-d'),
                    'date_incorporation' => $m->date_entree_service?->format('Y-m-d'),
                    'corps_ou_arme' => $m->unite,
                    'unite' => $m->unite,
                    'region' => $m->region,
                    'operation' => null,
                    'service_commande' => null,
                    'date_engagement' => null,
                    'date_evenement' => null,
                    'date_avis_recherche' => null,
                    'circonstances' => $m->motif_radiation,
                    'lieu' => null,
                    'avis_medecin' => null,
                    'observations' => 'Synchronisé depuis fiche personnel',
                ];
            }
        }

        return $items;
    }

    /**
     * Retourne la liste nominale pour la modale SPA (par grade, région ou unité, ou pertes d'un mois).
     */
    public function listerMilitairesFiltres(array $filters): array
    {
        ksort($filters);
        $v = Militaire::getCacheVersion();
        $cle = "v{$v}:spa:liste:" . md5(json_encode($filters));

        return Cache::remember($cle, 600, fn () => $this->filtrerMilitaires($filters));
    }

    private function filtrerMilitaires(array $filters): array
    {
        $militaires = $this->chargerMilitairesBase();

        $gradeCol = isset($filters['grade_col']) ? strtoupper(trim((string) $filters['grade_col'])) : null;
        $region = $filters['region'] ?? null;
        $unite = $filters['unite'] ?? null;
        $sexe = $filters['sexe'] ?? null;
        $mode = $filters['mode'] ?? 'spa'; // 'spa' | 'perte_mois' | 'gain_mois'
        $annee = isset($filters['annee']) ? (int) $filters['annee'] : (int) now()->year;
        $mois = isset($filters['mois']) ? (int) $filters['mois'] : null;

        $list = [];
        foreach ($militaires as $m) {
            $typePers = $m->getAttribute('type_personnel') ?? 'militaire';
            $mGradeCol = SpaReferentiel::resolveGradeSpaCode($typePers, $m->grade_id ? (int) $m->grade_id : null, $m->grade_actuel);

            if ($gradeCol && $gradeCol !== 'TOTAL' && $mGradeCol !== $gradeCol) {
                continue;
            }

            if ($mode === 'perte_mois' && $mois) {
                $start = Carbon::create($annee, $mois, 1)->startOfDay();
                $end = Carbon::create($annee, $mois, 1)->endOfMonth()->endOfDay();
                $isDecede = self::estDecede($m->statut);
                $isRadie = self::estRadie($m->statut);
                if (!$isDecede && !$isRadie) {
                    continue;
                }
                $radDateAttr = $m->getAttribute('date_radiation');
                $lossDate = $isDecede
                    ? ($m->date_deces ? Carbon::parse($m->date_deces)->startOfDay() : ($m->updated_at ? Carbon::parse($m->updated_at)->startOfDay() : null))
                    : ($radDateAttr ? Carbon::parse($radDateAttr)->startOfDay() : ($m->updated_at ? Carbon::parse($m->updated_at)->startOfDay() : null));
                if (!$lossDate || $lossDate->lt($start) || $lossDate->gt($end)) {
                    continue;
                }
            } elseif ($mode === 'gain_mois' && $mois) {
                $start = Carbon::create($annee, $mois, 1)->startOfDay();
                $end = Carbon::create($annee, $mois, 1)->endOfMonth()->endOfDay();
                if (!self::estStatutSpaActif($m->statut) && !self::estDecede($m->statut) && !self::estRadie($m->statut)) {
                    continue;
                }
                $entryDate = $m->date_entree_service
                    ? Carbon::parse($m->date_entree_service)->startOfDay()
                    : ($m->created_at ? Carbon::parse($m->created_at)->startOfDay() : null);
                if (!$entryDate || $entryDate->lt($start) || $entryDate->gt($end)) {
                    continue;
                }
            } else {
                if (!self::estStatutSpaActif($m->statut)) {
                    continue;
                }
            }

            if ($region) {
                if ($region === '__SANS_REGION__') {
                    if (SpaReferentiel::normalizeRegion($m->region) !== null) {
                        continue;
                    }
                } elseif (SpaReferentiel::normalizeRegion($m->region) !== $region) {
                    continue;
                }
            }

            if ($unite && SpaReferentiel::normalizeUnite($m->unite) !== $unite) {
                continue;
            }

            if ($sexe === 'F' || $sexe === 'D') {
                if (!self::estFeminin($m->sexe)) {
                    continue;
                }
            } elseif ($sexe === 'M' || $sexe === 'H') {
                if (self::estFeminin($m->sexe)) {
                    continue;
                }
            }

            $list[] = [
                'id' => $m->id,
                'uuid' => $m->uuid,
                'matricule' => $m->matricule,
                'nom_complet' => trim(($m->nom ?? '') . ' ' . ($m->prenom ?? '')),
                'grade' => $m->grade_actuel ?: $mGradeCol,
                'grade_spa' => $mGradeCol,
                'type_personnel' => $typePers,
                'sexe' => self::estFeminin($m->sexe) ? 'F' : 'M',
                'region' => $m->region ?: '-',
                'unite' => $m->unite ?: '-',
                'statut' => $m->statut,
                'date_evenement' => self::estDecede($m->statut)
                    ? $m->date_deces?->format('d/m/Y')
                    : (self::estRadie($m->statut) && $m->getAttribute('date_radiation') ? Carbon::parse($m->getAttribute('date_radiation'))->format('d/m/Y') : null),
                'motif' => self::estDecede($m->statut) ? $m->circonstances_deces : $m->motif_radiation,
            ];
        }

        return $list;
    }
}
