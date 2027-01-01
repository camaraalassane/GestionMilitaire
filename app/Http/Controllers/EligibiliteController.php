<?php

namespace App\Http\Controllers;

use App\Models\Militaire;
use App\Models\Alerte;
use App\Models\Grade;
use App\Exports\EligibilitesExport;
use App\Support\ReglesAvancement;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Inertia\Inertia;

class EligibiliteController extends Controller
{
    /**
     * Affiche la page des éligibilités pré-chargée avec la première page et les statistiques complètes.
     */
    public function index()
    {
        $formationsListe = $this->getFormationsListe();
        $gradesListe = $this->getGradesListe();

        $allComputed = $this->getAllComputedData();

        $initialPromotions = array_slice($allComputed['promotions'] ?? [], 0, 30);
        $initialTotal = count($allComputed['promotions'] ?? []);

        return Inertia::render('eligibilites/index', [
            'formationsListe' => $formationsListe,
            'gradesListe' => $gradesListe,
            'initialType' => 'promotions',
            'initialData' => $initialPromotions,
            'initialTotal' => $initialTotal,
            'initialStatistiques' => $allComputed['statistiques'] ?? [
                'total_promotions' => 0,
                'total_formations' => 0,
                'total_retraites' => 0,
                'total_contrats' => 0,
            ],
            'initialFormationCounts' => $allComputed['formation_counts'] ?? [],
            'initialGradeCounts' => $allComputed['grade_counts'] ?? [],
        ]);
    }

    /**
     * API: Récupère les éligibilités filtrées avec pagination et compteurs compacts.
     */
    public function getFiltered(Request $request)
    {
        $type = $request->input('type', 'promotions');
        $formation = $request->input('formation', '');
        $grade = $request->input('grade', '');
        $page = max(1, (int) $request->input('page', 1));
        $perPage = min(max((int) $request->input('per_page', 30), 5), 100);

        $allComputed = $this->getAllComputedData();

        $targetKey = in_array($type, ['promotions', 'formations', 'retraites', 'contrats']) ? $type : 'promotions';
        $items = $allComputed[$targetKey] ?? [];

        // Filtre par grade (supporte nom du grade ou identifiant ID)
        if (!empty($grade)) {
            $gradeNom = is_numeric($grade) ? Grade::where('id', (int) $grade)->value('nom_grade') : $grade;
            $items = array_values(array_filter($items, function ($item) use ($grade, $gradeNom) {
                $g = $item['militaire']['grade_actuel'] ?? '';
                return $g === $grade || ($gradeNom && $g === $gradeNom);
            }));
        }

        // Filtre par formation (uniquement pertinent pour le type 'formations')
        if (!empty($formation) && $targetKey === 'formations') {
            $items = array_values(array_filter($items, function ($item) use ($formation) {
                return ($item['formation'] ?? '') === $formation;
            }));
        }

        $total = count($items);
        $offset = ($page - 1) * $perPage;
        $paginated = array_slice($items, $offset, $perPage);

        return response()->json([
            'data' => $paginated,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => (int) max(1, ceil($total / $perPage)),
            'statistiques' => $allComputed['statistiques'] ?? [
                'total_promotions' => 0,
                'total_formations' => 0,
                'total_retraites' => 0,
                'total_contrats' => 0,
            ],
            'formation_counts' => $allComputed['formation_counts'] ?? [],
            'grade_counts' => $allComputed['grade_counts'] ?? [],
        ]);
    }

    /**
     * Récupère toutes les données d'éligibilités calculées et mises en cache.
     */
    public function getAllComputedData(): array
    {
        $v = \App\Models\Militaire::getCacheVersion();
        return Cache::remember("v{$v}:eligibilites:all_computed_data_uuid", 1800, function () {
            return $this->computeAll();
        });
    }

    /**
     * Calcule l'ensemble des éligibilités de manière ultra-optimisée.
     */
    private function computeAll(): array
    {
        $refDate = Carbon::create(Carbon::now()->year, 12, 31, 23, 59, 59);
        $refYear = $refDate->year;
        $refYearStr = (string) $refYear;
        $datePropStr = $refDate->format('Y-m-d');
        $now = Carbon::now()->startOfDay();
        $nowYear = (int) $now->year;
        $retraiteCache = Grade::pluck('retraite_obligatoire', 'nom_grade')->all();

        $militaires = Militaire::query()
            ->enActivite()
            ->whereNull('militaires.deleted_at')
            ->toBase()
            ->select([
                'id', 'uuid', 'matricule', 'nom', 'prenom', 'grade_actuel',
                'date_entree_service', 'date_derniere_promotion',
                'statut', 'a_permis_conduire', 'antecedent_judiciaire',
                'antecedent_disciplinaire', 'date_naissance',
                'unite', 'region'
            ])
            ->get();

        $militaireIds = $militaires->pluck('id')->all();

        $certsByMilitaire = [];
        $certDatesByMilitaire = [];
        $contratsByMilitaire = [];
        $alertesContrat = [];

        if (!empty($militaireIds)) {
            $certRows = DB::table('certificat_militaire')
                ->join('certificats', 'certificats.id', '=', 'certificat_militaire.certificat_id')
                ->whereIn('certificat_militaire.militaire_id', $militaireIds)
                ->whereNotNull('certificats.niveau_certificat')
                ->where('certificats.niveau_certificat', '!=', '')
                ->select('certificat_militaire.militaire_id', 'certificats.niveau_certificat', 'certificat_militaire.date_obtention')
                ->get();

            foreach ($certRows as $cr) {
                $certsByMilitaire[$cr->militaire_id][] = $cr->niveau_certificat;
                if (!empty($cr->date_obtention)) {
                    $certDatesByMilitaire[$cr->militaire_id][$cr->niveau_certificat] = (string) $cr->date_obtention;
                }
            }

            $contratRows = DB::table('contrats')
                ->whereIn('militaire_id', $militaireIds)
                ->where('statut', 'actif')
                ->orderByDesc('date_debut')
                ->select('militaire_id', 'statut', 'date_fin', 'date_debut')
                ->get();

            foreach ($contratRows as $cRow) {
                if (!isset($contratsByMilitaire[$cRow->militaire_id])) {
                    $contratsByMilitaire[$cRow->militaire_id] = $cRow;
                }
            }

            $alertesContrat = Alerte::whereIn('militaire_id', $militaireIds)
                ->where('type_alerte', 'contrat')
                ->where('est_vue', false)
                ->pluck('message', 'militaire_id')
                ->all();
        }

        $nowYmd = [$now->year, $now->month, $now->day];
        $completedYearsNow = static function (?string $dateStr) use ($nowYmd): int {
            if (!$dateStr) {
                return 0;
            }
            $y = (int) substr($dateStr, 0, 4);
            $mo = (int) substr($dateStr, 5, 2);
            $d = (int) substr($dateStr, 8, 2);
            if ($y <= 0) {
                return 0;
            }
            $years = $nowYmd[0] - $y;
            if ($nowYmd[1] < $mo || ($nowYmd[1] === $mo && $nowYmd[2] < $d)) {
                $years--;
            }
            return max(0, $years);
        };

        $makeMilitaireInfo = function ($m, $grade) {
            return [
                'id' => $m->id,
                'uuid' => $m->uuid,
                'matricule' => $m->matricule,
                'nom' => $m->nom,
                'prenom' => $m->prenom,
                'grade_actuel' => $grade,
                'unite' => $m->unite ?? '',
                'region' => $m->region ?? '',
            ];
        };

        $allPromotions = [];
        $allFormations = [];
        $allRetraites = [];
        $allContrats = [];
        $formationCounts = [];
        $gradeCounts = [];

        $gradesContrats = [
            'Soldat 2', 'Soldat 1', 'Caporal', 'Caporal-chef',
            'Sergent', 'Sergent-Chef', 'Adjudant', 'Adjudant-Chef', 'Major',
            'Sapeur 1ère classe',
        ];

        foreach ($militaires as $m) {
            $grade = $m->grade_actuel;
            $hasAntecedents = ($m->antecedent_judiciaire || $m->antecedent_disciplinaire);
            $conditionsBase = !$hasAntecedents;

            $dNaissance = $m->date_naissance ? (string) $m->date_naissance : null;
            $dEntree = $m->date_entree_service ? (string) $m->date_entree_service : null;
            $dPromo = $m->date_derniere_promotion ? (string) $m->date_derniere_promotion : null;

            $certs = $certsByMilitaire[$m->id] ?? [];
            $certDates = $certDatesByMilitaire[$m->id] ?? [];

            // 1. PROMOTIONS
            $promo = ReglesAvancement::evaluerPromotion(
                $grade,
                $certs,
                $dNaissance,
                $dEntree,
                $dPromo,
                $refDate,
                $conditionsBase,
                $now
            );

            if ($promo) {
                $gradeCible = $promo['grade_cible'];
                $dateAnciennete = $promo['date_anciennete'];
                $promoDetail = $promo['detail'];

                if ($dateAnciennete && $dateAnciennete->year <= $refYear) {
                    $msg = "Proposable pour {$refYearStr} (ancienneté atteinte le " . $dateAnciennete->format('d/m/Y') . ")";
                } elseif ($dateAnciennete) {
                    $msg = "Proposable pour {$refYearStr} (ancienneté atteinte le " . $dateAnciennete->format('d/m/Y') . " - dans l'année)";
                } elseif ($promoDetail) {
                    $msg = "Proposable pour {$refYearStr} ({$promoDetail})";
                } else {
                    $msg = "Proposable pour {$refYearStr}";
                }

                $datePromoManquante = !empty($promo['date_promo_manquante']);
                if ($datePromoManquante) {
                    $msg .= " · Date dernière promo manquante (calcul sur entrée en service — à mettre à jour)";
                }

                $allPromotions[] = [
                    'militaire' => $makeMilitaireInfo($m, $grade),
                    'type' => 'Promotion',
                    'grade_cible' => $gradeCible,
                    'message' => $msg,
                    'date_estimation' => $datePropStr,
                    'annee_proposition' => $refYearStr,
                    'date_anciennete' => $dateAnciennete ? $dateAnciennete->format('Y-m-d') : null,
                    'date_promo_manquante' => $datePromoManquante,
                ];

                $gradeCounts[$grade] = ($gradeCounts[$grade] ?? 0) + 1;
            }

            // 2. FORMATIONS
            $eligibleFormations = ReglesAvancement::evaluerFormations(
                $grade,
                $certs,
                $certDates,
                $dNaissance,
                $dEntree,
                $dPromo,
                $refDate,
                $conditionsBase,
                (bool) $m->a_permis_conduire,
                $now
            );

            foreach ($eligibleFormations as $f) {
                $dCond = $f['date_conditions'];
                if ($dCond) {
                    $suffixe = " (conditions remplies le " . $dCond->format('d/m/Y') . ")";
                } elseif ($f['detail'] !== '') {
                    $suffixe = " ({$f['detail']})";
                } else {
                    $suffixe = "";
                }

                $allFormations[] = [
                    'militaire' => $makeMilitaireInfo($m, $grade),
                    'formation' => $f['formation'],
                    'nom_formation' => $f['nom_formation'],
                    'message' => "Proposable pour {$refYearStr}{$suffixe}",
                    'date_estimation' => $datePropStr,
                    'annee_proposition' => $refYearStr,
                    'date_conditions' => $dCond ? $dCond->format('Y-m-d') : null,
                ];
                $formationCounts[$f['formation']] = ($formationCounts[$f['formation']] ?? 0) + 1;
            }

            // 3. RETRAITES (Optimisation : calcul uniquement pour les militaires proches de la retraite)
            $ageRetraite = $retraiteCache[$grade] ?? null;
            if ($ageRetraite && $dNaissance) {
                $anneeRetraite = Militaire::calculerAnneeRetraitePour($dNaissance, $grade, (int) $ageRetraite);
                if ($anneeRetraite !== null && $anneeRetraite >= $nowYear - 1 && $anneeRetraite <= $nowYear + 1) {
                    $dRetraite = Carbon::parse($dNaissance)->addYears((int) $ageRetraite);
                    if ($dRetraite->month === 12 && $dRetraite->day === 31) {
                        $dRetraite->addDay();
                    }
                    $diffJours = $now->diffInDays($dRetraite, false);
                    $moisRestants = (int) floor($diffJours / 30);
                    if ($moisRestants <= 12 && $diffJours >= 0) {
                        $allRetraites[] = [
                            'militaire' => $makeMilitaireInfo($m, $grade),
                            'date_retraite' => $dRetraite->format('Y-m-d'),
                            'date_retraite_formatted' => $dRetraite->format('d/m/Y'),
                            'mois_restants' => $moisRestants,
                        ];
                    }
                }
            }

            // 4. CONTRATS
            $hasContratAlerte = isset($alertesContrat[$m->id]);
            $isEligibleContrat = $hasContratAlerte;
            $cActif = $contratsByMilitaire[$m->id] ?? null;
            $cDateFinObj = ($cActif && !empty($cActif->date_fin)) ? Carbon::parse($cActif->date_fin) : null;
            $anneesServiceContrat = $completedYearsNow($dEntree);

            if (!$isEligibleContrat && $conditionsBase && in_array($grade, $gradesContrats, true)) {
                if (!$cDateFinObj || !$cDateFinObj->isFuture() || $cDateFinObj->diffInDays($now) <= 180) {
                    if (!$dEntree || $anneesServiceContrat >= 5) {
                        $isEligibleContrat = true;
                    }
                }
            }

            if ($isEligibleContrat) {
                $msgContrat = $alertesContrat[$m->id] ?? ($anneesServiceContrat > 0
                    ? "Renouvellement de contrat requis pour {$m->prenom} {$m->nom} ({$anneesServiceContrat} ans de service) - Grade: {$grade}"
                    : "Régularisation / Renouvellement de contrat requis pour {$m->prenom} {$m->nom} (sans contrat actif) - Grade: {$grade}");
                $allContrats[] = [
                    'militaire' => $makeMilitaireInfo($m, $grade),
                    'annees_service' => $anneesServiceContrat,
                    'statut_contrat' => $cActif ? 'actif' : 'sans contrat',
                    'date_echeance' => $cDateFinObj?->format('Y-m-d'),
                    'message' => $msgContrat,
                ];
            }
        }

        // Tri
        usort($allPromotions, fn($a, $b) => strcmp($a['date_estimation'] ?? '', $b['date_estimation'] ?? ''));
        usort($allFormations, fn($a, $b) => strcmp($a['date_estimation'] ?? '', $b['date_estimation'] ?? ''));
        usort($allRetraites, fn($a, $b) => $a['date_retraite'] <=> $b['date_retraite']);
        usort($allContrats, fn($a, $b) => $b['annees_service'] <=> $a['annees_service']);

        return [
            'promotions' => $allPromotions,
            'formations' => $allFormations,
            'retraites' => $allRetraites,
            'contrats' => $allContrats,
            'statistiques' => [
                'total_promotions' => count($allPromotions),
                'total_formations' => count($allFormations),
                'total_retraites' => count($allRetraites),
                'total_contrats' => count($allContrats),
            ],
            'formation_counts' => $formationCounts,
            'grade_counts' => $gradeCounts,
        ];
    }

    /**
     * Récupère la liste unique de toutes les formations.
     */
    private function getFormationsListe(): array
    {
        return [
            ['id' => 'BE', 'nom' => 'BE (Brevet Élémentaire)'],
            ['id' => 'CT1', 'nom' => 'CT1 (Certificat Technique N1)'],
            ['id' => 'CAT1', 'nom' => 'CAT1 (Certificat Technique Niveau 1)'],
            ['id' => 'CAT2', 'nom' => 'CAT2 (Certificat Technique Niveau 2)'],
            ['id' => 'CIA', 'nom' => 'CIA (Certificat Interarmes)'],
            ['id' => 'BA1', 'nom' => 'BA1 (Brevet d\'Arme N1)'],
            ['id' => 'BA2', 'nom' => 'BA2 (Brevet d\'Arme N2)'],
            ['id' => 'APLI', 'nom' => 'APLI (Cour d\'Application)'],
            ['id' => 'CFCU', 'nom' => 'CFCU (Cour des Futurs Commandants)'],
            ['id' => 'CEM', 'nom' => 'CEM (Cour d\'État-Major)'],
            ['id' => 'CERT_EM', 'nom' => 'Certificat d\'État-Major'],
            ['id' => 'ECOLE_GUERRE', 'nom' => 'École de Guerre'],
        ];
    }

    /**
     * Récupère la liste unique de tous les grades.
     */
    private function getGradesListe(): \Illuminate\Support\Collection
    {
        return Grade::getAllCached()
            ->sortByDesc('ordre')
            ->values()
            ->map(fn($g) => [
                'id' => $g->nom_grade,
                'nom' => $g->nom_grade
            ]);
    }

    /**
     * Exporte les éligibilités vers Excel.
     */
    public function export(Request $request)
    {
        $type = $request->input('type', 'all');
        $formation = $request->input('formation', '');
        $grade = $request->input('grade', '');
        $exportAll = filter_var($request->input('export_all', false), FILTER_VALIDATE_BOOLEAN) || ($type === 'all');

        $allComputed = $this->getAllComputedData();

        $exportData = [];
        $categories = $exportAll ? ['promotions', 'formations', 'retraites', 'contrats'] : ([$type] ?: ['promotions']);

        foreach ($categories as $cat) {
            $catItems = $allComputed[$cat] ?? [];
            if (!empty($grade)) {
                $gradeNom = is_numeric($grade) ? Grade::where('id', (int) $grade)->value('nom_grade') : $grade;
                $catItems = array_values(array_filter($catItems, fn($it) => ($it['militaire']['grade_actuel'] ?? '') === $grade || ($gradeNom && ($it['militaire']['grade_actuel'] ?? '') === $gradeNom)));
            }
            if (!empty($formation) && $cat === 'formations') {
                $catItems = array_values(array_filter($catItems, fn($it) => ($it['formation'] ?? '') === $formation));
            }
            $exportData[$cat] = $catItems;
        }

        $totalItems = 0;
        foreach ($exportData as $items) {
            $totalItems += count($items);
        }

        if ($totalItems === 0) {
            return redirect()->back()->with('error', 'Aucune donnée à exporter.');
        }

        $typeName = $type ?: 'all';
        $fileName = "eligibilites_{$typeName}_" . date('Y-m-d_His') . '.xlsx';

        return Excel::download(new EligibilitesExport($exportData, $type), $fileName);
    }
}
