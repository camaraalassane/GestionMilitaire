<?php

namespace App\Http\Controllers;

use App\Models\Militaire;
use App\Models\Alerte;
use App\Models\Grade;
use App\Services\SituationPriseArmeService;
use App\Support\SpaReferentiel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ProposablesAnneeNExport;
use App\Exports\ProposablesAnneeN1Export;
use App\Exports\RetraitesAnneeNExport;
use App\Exports\RetraitesAnneeN1Export;

class DashboardController extends Controller
{
    /** Grades actuels pour lesquels getGradeCible() a une règle de promotion. */
    private const GRADES_AVEC_REGLE_PROMOTION = [
        'Sous-lieutenant', 'Lieutenant', 'Capitaine', 'Commandant', 'Lieutenant-colonel', 'Colonel',
        'Soldat 1', 'Caporal', 'Sergent', 'Sergent-Chef', 'Adjudant', 'Adjudant-Chef', 'Adjudant-Chef major',
    ];

    /**
     * Affiche le tableau de bord.
     */
    public function index()
    {
        $alertesNonVues = Alerte::where('est_vue', false)
            ->where('type_alerte', '!=', 'mutation')
            ->with(['militaire' => fn($q) => $q->select('id', 'uuid', 'nom', 'prenom', 'matricule')])
            ->orderBy('date_echeance')
            ->take(5)
            ->get()
            ->map(fn($alerte) => [
                'id' => $alerte->id,
                'message' => $alerte->message,
                'type_alerte' => $alerte->type_alerte,
                'date_echeance' => $alerte->date_echeance,
                'est_vue' => $alerte->est_vue,
                'militaire' => $alerte->militaire ? [
                    'id' => $alerte->militaire->id,
                    'uuid' => $alerte->militaire->uuid,
                    'nom' => $alerte->militaire->nom,
                    'prenom' => $alerte->militaire->prenom,
                    'matricule' => $alerte->militaire->matricule,
                ] : null,
            ]);

        $v = Militaire::getCacheVersion();
        $statistiques = Cache::remember("v{$v}:dashboard:statistiques_cards", 120, function () {
            return [
                'total_militaires' => Militaire::count(),
                'militaires_actifs' => Militaire::enActivite()->count(),
                'total_retraites' => Militaire::where('statut', 'LIKE', 'retrait%')->count(),
                'total_decedes' => Militaire::where(function($q) {
                    $q->where('statut', 'LIKE', 'd%c%d%')->orWhere('statut', 'LIKE', 'mort%');
                })->count(),
            ];
        });

        // Calcul dynamique en temps réel pour une mise à jour instantanée sans attendre l'expiration du cache
        $statistiques['alertes_non_vues'] = Alerte::where('est_vue', false)->count();

        $grades = Cache::remember("v{$v}:dashboard:grades_distribution", 3600, function () {
            return Grade::withCount(['militaires' => fn($q) => $q->enActivite()])
                ->orderBy('ordre', 'desc')
                ->get(['id', 'nom_grade', 'type_grade', 'ordre'])
                ->map(fn($g) => [
                    'id' => $g->id,
                    'nom_grade' => $g->nom_grade,
                    'type_grade' => $g->type_grade,
                    'militaires_count' => $g->militaires_count,
                ]);
        });

        // Pré-réchauffer les modules lourds (Éligibilités & Avancement) en arrière-plan sans ralentir le dashboard
        // Une seule fois par version de cache : sans ce marqueur, chaque visite relisait et désérialisait
        // trois gros jeux de données déjà en cache.
        if (Cache::add("v{$v}:dashboard:warmup_done", 1, 1800)) {
            dispatch(function () {
                try {
                    app(\App\Http\Controllers\EligibiliteController::class)->getAllComputedData();
                    app(SituationPriseArmeService::class)->calculerDonneesSPA((int) date('Y'));
                    app(\App\Http\Controllers\AvancementController::class)->buildCandidatesList((int) date('Y'));
                } catch (\Throwable $e) {
                    // Silencieux pour préserver la robustesse
                }
            })->afterResponse();
        }

        return Inertia::render('Dashboard', [
            'alertesNonVues' => $alertesNonVues,
            'statistiques' => $statistiques,
            'grades' => $grades,
            'graphiques' => Inertia::defer(fn () => Cache::remember(
                "v{$v}:dashboard:graphiques",
                3600,
                fn () => $this->buildGraphiques()
            )),
            'statsAvancement' => Inertia::defer(function () use ($v) {
                return Cache::remember("v{$v}:dashboard:statistiques", 3600, function () {
                    $retraites = $this->getRetraitesBoth();
                    $proposables = $this->getProposablesBoth();

                    return [
                        'total_retraites_n' => $retraites['retraitesN']['total'] ?? 0,
                        'total_retraites_n1' => $retraites['retraitesN1']['total'] ?? 0,
                        'total_proposables_n' => $proposables['proposablesN']['total'] ?? 0,
                        'total_proposables_n1' => $proposables['proposablesN1']['total'] ?? 0,
                    ];
                });
            }),
        ]);
    }

    /**
     * Répartitions des militaires en activité, pour les graphiques.
     */
    private function buildGraphiques(): array
    {
        $rows = Militaire::enActivite()
            ->toBase()
            ->select('statut', 'region', 'sexe', 'date_naissance')
            ->get();

        $annee = (int) date('Y');
        $ages = ['Moins de 25' => 0, '25–29' => 0, '30–34' => 0, '35–39' => 0, '40–44' => 0, '45–49' => 0, '50–54' => 0, '55 et plus' => 0];
        $statuts = $regions = [];
        $femmes = 0;

        foreach ($rows as $r) {
            $statut = mb_strtolower(trim((string) $r->statut)) ?: 'non renseigné';
            $statuts[$statut] = ($statuts[$statut] ?? 0) + 1;

            $region = SpaReferentiel::normalizeRegion($r->region) ?? 'Non précisée';
            $regions[$region] = ($regions[$region] ?? 0) + 1;

            $femmes += SituationPriseArmeService::estFeminin($r->sexe) ? 1 : 0;

            if ($r->date_naissance) {
                $age = $annee - (int) substr((string) $r->date_naissance, 0, 4);
                $tranche = $age < 25 ? 0 : min(7, intdiv($age - 20, 5));
                $ages[array_keys($ages)[$tranche]]++;
            }
        }

        arsort($statuts);
        ksort($regions, SORT_NATURAL);
        $liste = fn (array $t) => collect($t)->map(fn ($n, $label) => ['label' => (string) $label, 'total' => $n])->values()->all();

        return [
            'statuts' => $liste($statuts),
            'regions' => $liste($regions),
            'ages' => $liste($ages),
            'femmes' => $femmes,
            'hommes' => $rows->count() - $femmes,
        ];
    }

    /**
     * Charge une section spécifique du tableau de bord depuis le cache ou la calcule.
     */
    public function section(Request $request)
    {
        $section = $request->get('section', 'retraitesN');
        $data = $this->getCachedSection($section);
        return response()->json($data);
    }

    /**
     * Récupère les données d'une section mises en cache.
     */
    public function getCachedSection(string $section): array
    {
        $v = \App\Models\Militaire::getCacheVersion();
        return Cache::remember("v{$v}:dashboard:section:{$section}", 1800, function () use ($section) {
            return $this->buildSectionData($section);
        });
    }

    /**
     * Calcule et met en cache l'ensemble des départs en retraite (N et N+1) en une seule passe optimisée.
     */
    public function getRetraitesBoth(): array
    {
        $v = \App\Models\Militaire::getCacheVersion();
        return Cache::remember("v{$v}:dashboard:retraites_both", 1800, function () {
            $aujourdhui = Carbon::now();
            $anneeCourante = (int) $aujourdhui->year;
            $anneeN1 = $anneeCourante + 1;

            $gradeMeta = $this->getGradeMetadata();

            $militaires = Militaire::where(function($q) {
                    $q->enActivite()
                      ->orWhere('statut', 'LIKE', 'retrait%');
                })
                ->whereNotNull('date_naissance')
                ->whereNotNull('grade_actuel')
                ->select('id', 'uuid', 'nom', 'prenom', 'matricule', 'grade_actuel', 'grade_id', 'statut', 'date_naissance')
                ->get();

            $retN = [];
            $retN1 = [];

            foreach ($militaires as $militaire) {
                $gradeName = trim($militaire->grade_actuel);
                $ageRetraite = $gradeMeta['retraiteByName'][mb_strtolower($gradeName)] ?? Grade::getRetraiteForGrade($gradeName);
                if (!$ageRetraite) continue;

                $birthYear = (int) substr($militaire->date_naissance, 0, 4);
                if (!$birthYear) continue;

                $anneeRetraite = $birthYear + $ageRetraite;
                $dateRetraite = $militaire->calculerDateRetraite();
                if (!$dateRetraite) continue;

                $estActif = $militaire->estEnActivite();
                $gradeOrdre = $this->resolveGradeOrdre($militaire->grade_id, $militaire->grade_actuel, $gradeMeta);

                if ($anneeRetraite === $anneeCourante || ($estActif && $anneeRetraite < $anneeCourante)) {
                    $retN[] = [
                        'id' => $militaire->id,
                        'uuid' => $militaire->uuid,
                        'matricule' => $militaire->matricule,
                        'nom' => $militaire->nom,
                        'prenom' => $militaire->prenom,
                        'nom_complet' => $militaire->nom . ' ' . $militaire->prenom,
                        'grade_actuel' => $militaire->grade_actuel,
                        'grade_ordre' => $gradeOrdre,
                        'statut' => $militaire->statut,
                        'date_retraite' => $dateRetraite->format('Y-m-d'),
                        'date_retraite_formatted' => $dateRetraite->format('d/m/Y'),
                    ];
                } elseif ($estActif && $anneeRetraite === $anneeN1) {
                    $retN1[] = [
                        'id' => $militaire->id,
                        'uuid' => $militaire->uuid,
                        'matricule' => $militaire->matricule,
                        'nom' => $militaire->nom,
                        'prenom' => $militaire->prenom,
                        'nom_complet' => $militaire->nom . ' ' . $militaire->prenom,
                        'grade_actuel' => $militaire->grade_actuel,
                        'grade_ordre' => $gradeOrdre,
                        'statut' => $militaire->statut,
                        'date_retraite' => $dateRetraite->format('Y-m-d'),
                        'date_retraite_formatted' => $dateRetraite->format('d/m/Y'),
                    ];
                }
            }

            $this->sortByGradeDescThenDate($retN, 'date_retraite');
            $this->sortByGradeDescThenDate($retN1, 'date_retraite');

            $columns = [
                ['field' => 'grade_actuel', 'sortField' => 'grade_ordre', 'header' => 'Grade actuel', 'sortable' => true],
                ['field' => 'matricule', 'header' => 'Matricule', 'sortable' => true],
                ['field' => 'nom_complet', 'header' => 'Nom et Prénom', 'sortable' => true],
                ['field' => 'date_retraite_formatted', 'sortField' => 'date_retraite', 'header' => 'Date de retraite', 'sortable' => true],
            ];

            return [
                'retraitesN' => [
                    'data' => $retN,
                    'title' => "Retraites - Année {$anneeCourante}",
                    'icon' => 'pi pi-calendar text-red-500',
                    'total' => count($retN),
                    'sortField' => 'grade_ordre',
                    'sortOrder' => -1,
                    'columns' => $columns,
                ],
                'retraitesN1' => [
                    'data' => $retN1,
                    'title' => "Retraites - Année {$anneeN1}",
                    'icon' => 'pi pi-calendar-plus text-orange-500',
                    'total' => count($retN1),
                    'sortField' => 'grade_ordre',
                    'sortOrder' => -1,
                    'columns' => $columns,
                ],
            ];
        });
    }

    /**
     * Calcule et met en cache l'ensemble des proposables (N et N+1) en une seule passe optimisée.
     */
    public function getProposablesBoth(): array
    {
        $v = \App\Models\Militaire::getCacheVersion();
        return Cache::remember("v{$v}:dashboard:proposables_both", 1800, function () {
            $aujourdhui = Carbon::now();
            $anneeCourante = (int) $aujourdhui->year;
            $anneeN1 = $anneeCourante + 1;
            $datePropN = Carbon::create($anneeCourante, 12, 31, 23, 59, 59);
            $datePropN1 = Carbon::create($anneeN1, 12, 31, 23, 59, 59);

            $gradeMeta = $this->getGradeMetadata();

            $militairesActifs = Militaire::enActivite()
                ->select('id', 'uuid', 'nom', 'prenom', 'matricule', 'grade_actuel', 'grade_id', 'date_naissance', 'date_entree_service', 'date_derniere_promotion', 'antecedent_judiciaire', 'antecedent_disciplinaire')
                ->with(['certificats' => fn($q) => $q->select('certificats.id', 'certificats.nom_certificat', 'certificats.niveau_certificat')])
                ->get();

            $propN = [];
            $propN1 = [];
            $exclusIds = [];

            // Année N
            foreach ($militairesActifs as $m) {
                $gradeCible = $this->getGradeCible($m, $anneeCourante);
                if (!$gradeCible) continue;

                $dateAnciennete = $this->getDateAncienneteReelle($m, $gradeCible);
                if (!$dateAnciennete || $dateAnciennete > $datePropN) continue;

                $propN[] = [
                    'id' => $m->id,
                    'uuid' => $m->uuid,
                    'matricule' => $m->matricule,
                    'nom' => $m->nom,
                    'prenom' => $m->prenom,
                    'nom_complet' => $m->nom . ' ' . $m->prenom,
                    'grade_actuel' => $m->grade_actuel,
                    'grade_ordre' => $this->resolveGradeOrdre($m->grade_id, $m->grade_actuel, $gradeMeta),
                    'grade_cible' => $gradeCible,
                    'date_proposition' => $datePropN->format('Y-m-d'),
                    'date_proposition_formatted' => $datePropN->format('d/m/Y'),
                    'date_anciennete' => $dateAnciennete->format('Y-m-d'),
                    'date_anciennete_formatted' => $dateAnciennete->format('d/m/Y'),
                    'anciennete_grade_formatted' => $this->getAncienneteGradeFormatted($m, $datePropN),
                ];
                $exclusIds[$m->id] = true;
            }

            // Année N+1 (exclut les militaires déjà éligibles en N)
            foreach ($militairesActifs as $m) {
                if (isset($exclusIds[$m->id])) continue;

                $gradeCible = $this->getGradeCible($m, $anneeN1);
                if (!$gradeCible) continue;

                $dateAnciennete = $this->getDateAncienneteReelle($m, $gradeCible);
                if (!$dateAnciennete || $dateAnciennete > $datePropN1) continue;

                $propN1[] = [
                    'id' => $m->id,
                    'uuid' => $m->uuid,
                    'matricule' => $m->matricule,
                    'nom' => $m->nom,
                    'prenom' => $m->prenom,
                    'nom_complet' => $m->nom . ' ' . $m->prenom,
                    'grade_actuel' => $m->grade_actuel,
                    'grade_ordre' => $this->resolveGradeOrdre($m->grade_id, $m->grade_actuel, $gradeMeta),
                    'grade_cible' => $gradeCible,
                    'date_proposition' => $datePropN1->format('Y-m-d'),
                    'date_proposition_formatted' => $datePropN1->format('d/m/Y'),
                    'date_anciennete' => $dateAnciennete->format('Y-m-d'),
                    'date_anciennete_formatted' => $dateAnciennete->format('d/m/Y'),
                    'anciennete_grade_formatted' => $this->getAncienneteGradeFormatted($m, $datePropN1),
                ];
            }

            $this->sortByGradeDescThenDate($propN, 'date_anciennete');
            $this->sortByGradeDescThenDate($propN1, 'date_anciennete');

            $columns = [
                ['field' => 'grade_actuel', 'sortField' => 'grade_ordre', 'header' => 'Grade actuel', 'sortable' => true],
                ['field' => 'anciennete_grade_formatted', 'header' => 'Ancienneté grade', 'sortable' => true],
                ['field' => 'matricule', 'header' => 'Matricule', 'sortable' => true],
                ['field' => 'nom_complet', 'header' => 'Nom et Prénom', 'sortable' => true],
                ['field' => 'grade_cible', 'header' => 'Grade cible', 'sortable' => true],
                ['field' => 'date_anciennete_formatted', 'sortField' => 'date_anciennete', 'header' => 'Date ancienneté', 'sortable' => true],
                ['field' => 'date_proposition_formatted', 'sortField' => 'date_proposition', 'header' => 'Date proposition', 'sortable' => true],
            ];

            return [
                'proposablesN' => [
                    'data' => $propN,
                    'title' => "Proposables - Année {$anneeCourante}",
                    'icon' => 'pi pi-star text-purple-500',
                    'total' => count($propN),
                    'sortField' => 'grade_ordre',
                    'sortOrder' => -1,
                    'columns' => $columns,
                ],
                'proposablesN1' => [
                    'data' => $propN1,
                    'title' => "Proposables - Année {$anneeN1}",
                    'icon' => 'pi pi-star text-indigo-500',
                    'total' => count($propN1),
                    'sortField' => 'grade_ordre',
                    'sortOrder' => -1,
                    'columns' => $columns,
                ],
            ];
        });
    }

    /**
     * Construit les données pour une section demandée.
     */
    private function buildSectionData(string $section): array
    {
        return match ($section) {
            'retraitesN'    => $this->getRetraitesBoth()['retraitesN'] ?? [],
            'retraitesN1'   => $this->getRetraitesBoth()['retraitesN1'] ?? [],
            'proposablesN'  => $this->getProposablesBoth()['proposablesN'] ?? [],
            'proposablesN1' => $this->getProposablesBoth()['proposablesN1'] ?? [],
            default         => abort(400, 'Section invalide'),
        };
    }

    // -------------------------------------------------------------------------
    // Méthodes de calcul
    // -------------------------------------------------------------------------

    /**
     * Construit les tables de correspondance pour l'âge de retraite et l'ordre hiérarchique des grades.
     */
    private function getGradeMetadata(): array
    {
        $retraiteByName = [];
        $ordreById = [];
        $ordreByKey = [];

        foreach (Grade::all(['id', 'nom_grade', 'code_grade', 'ordre', 'retraite_obligatoire']) as $g) {
            if ($g->retraite_obligatoire !== null) {
                $age = (int) $g->retraite_obligatoire;
                if ($g->nom_grade) $retraiteByName[mb_strtolower(trim($g->nom_grade))] = $age;
                if ($g->code_grade) $retraiteByName[mb_strtolower(trim($g->code_grade))] = $age;
            }

            if ($g->ordre !== null) {
                $ordre = (int) $g->ordre;
                $ordreById[(int) $g->id] = $ordre;
                if ($g->nom_grade) $ordreByKey[mb_strtolower(trim($g->nom_grade))] = $ordre;
                if ($g->code_grade) $ordreByKey[mb_strtolower(trim($g->code_grade))] = $ordre;
            }
        }

        return [
            'retraiteByName' => $retraiteByName,
            'ordreById' => $ordreById,
            'ordreByKey' => $ordreByKey,
        ];
    }

    /**
     * Retourne l'ordre hiérarchique numérique d'un grade (plus élevé = grade supérieur).
     */
    private function resolveGradeOrdre(?int $gradeId, ?string $gradeActuel, array $gradeMeta): int
    {
        if ($gradeId !== null && isset($gradeMeta['ordreById'][$gradeId])) {
            return $gradeMeta['ordreById'][$gradeId];
        }

        $key = mb_strtolower(trim((string) $gradeActuel));
        return $key !== '' && isset($gradeMeta['ordreByKey'][$key])
            ? $gradeMeta['ordreByKey'][$key]
            : -1;
    }

    /**
     * Trie une liste du grade supérieur au grade inférieur, puis par date croissante et nom.
     */
    private function sortByGradeDescThenDate(array &$items, string $dateKey): void
    {
        usort($items, function ($a, $b) use ($dateKey) {
            $cmpOrdre = ($b['grade_ordre'] ?? -1) <=> ($a['grade_ordre'] ?? -1);
            if ($cmpOrdre !== 0) {
                return $cmpOrdre;
            }

            $cmpDate = strcmp((string) ($a[$dateKey] ?? ''), (string) ($b[$dateKey] ?? ''));
            if ($cmpDate !== 0) {
                return $cmpDate;
            }

            return strcmp((string) ($a['nom_complet'] ?? ''), (string) ($b['nom_complet'] ?? ''));
        });
    }

    /**
     * Retourne la date de proposition (31 décembre de l'année cible)
     */
    private function getDateProposition($anneeCible)
    {
        return Carbon::create($anneeCible, 12, 31, 23, 59, 59);
    }

    /**
     * Calcule l'ancienneté dans le grade au format années/mois.
     */
    private function getAncienneteGradeFormatted($militaire, $dateProposition)
    {
        $dateReference = $dateProposition;
        $dateDernierePromotion = $militaire->date_derniere_promotion;
        $dateEntreeService = $militaire->date_entree_service;
        
        $dateAnciennete = $dateDernierePromotion ?? $dateEntreeService;
        
        if (!$dateAnciennete) {
            return '0 an';
        }
        
        $diff = Carbon::parse($dateAnciennete)->diff($dateReference);
        $years = $diff->y;
        $months = $diff->m;
        
        if ($years > 0 && $months > 0) {
            return "{$years} an" . ($years > 1 ? 's' : '') . " et {$months} mois";
        } elseif ($years > 0) {
            return "{$years} an" . ($years > 1 ? 's' : '');
        } elseif ($months > 0) {
            return "{$months} mois";
        } else {
            return "moins d'1 mois";
        }
    }

    /**
     * Détermine le grade cible pour un militaire à une année donnée.
     * 
     * @param Militaire $militaire
     * @param int $anneeReference Année de référence (2026 pour N, 2027 pour N+1)
     */
    private function getGradeCible($militaire, $anneeReference)
    {
        $grade = $militaire->grade_actuel;

        // Grades sans règle de promotion (Soldat 2, élèves, généraux…) : rien à calculer.
        // Les calculs de dates (Carbon) coûtent ~0,3 ms chacun : sur ~3 000 militaires,
        // les faire pour tout le monde rendait le tableau de bord lent à cache vide.
        if (!in_array($grade, self::GRADES_AVEC_REGLE_PROMOTION, true)) {
            return null;
        }

        $certificatsObtenus = $militaire->certificats->pluck('niveau_certificat')->toArray();
        $conditionsBase = !$militaire->antecedent_judiciaire && !$militaire->antecedent_disciplinaire;

        // Anciennetés au 31 décembre de l'année de référence et âge :
        // calculés une seule fois, et seulement si la règle du grade les utilise.
        $dateReference = Carbon::create($anneeReference, 12, 31, 23, 59, 59);
        $memo = [];
        $ancienneteGrade = function () use (&$memo, $militaire, $dateReference) {
            return $memo['grade'] ??= $militaire->date_derniere_promotion
                ? $militaire->date_derniere_promotion->diffInYears($dateReference)
                : 0;
        };
        $ancienneteTotale = function () use (&$memo, $militaire, $dateReference) {
            return $memo['totale'] ??= $militaire->date_entree_service
                ? $militaire->date_entree_service->diffInYears($dateReference)
                : 0;
        };
        $age = function () use (&$memo, $militaire) {
            return $memo['age'] ??= $militaire->age;
        };

        // === PROMOTIONS OFFICIERS ===
        if ($grade == 'Sous-lieutenant' && $ancienneteGrade() >= 2) {
            return 'Lieutenant';
        }

        if ($grade == 'Lieutenant' && $ancienneteGrade() >= 3) {
            return 'Capitaine';
        }

        if ($grade == 'Capitaine' && $ancienneteGrade() >= 3) {
            return 'Commandant';
        }

        if ($grade == 'Commandant' && $ancienneteGrade() >= 3) {
            return 'Lieutenant-colonel';
        }

        if ($grade == 'Lieutenant-colonel' && $ancienneteGrade() >= 3) {
            return 'Colonel';
        }

        if ($grade == 'Colonel' && $ancienneteGrade() >= 6) {
            return 'Colonel-Major';
        }

        // === PROMOTIONS SOUS-OFFICIERS ===
        if ($grade == 'Soldat 1' && in_array('CAT1', $certificatsObtenus) && $conditionsBase && $ancienneteTotale() >= 5) {
            return 'Caporal';
        }

        if ($grade == 'Caporal' && in_array('CAT1', $certificatsObtenus) && in_array('CAT2', $certificatsObtenus) && $conditionsBase) {
            return 'Sergent';
        }

        if ($grade == 'Caporal' && in_array('CAT1', $certificatsObtenus) && !in_array('CAT2', $certificatsObtenus) && $conditionsBase && $age() >= 47 && $ancienneteGrade() >= 3) {
            return 'Caporal-chef';
        }

        if ($grade == 'Sergent' && $conditionsBase && $ancienneteGrade() >= 2 && $ancienneteTotale() >= 5) {
            return 'Sergent-Chef';
        }

        if ($grade == 'Sergent-Chef' && $conditionsBase && $ancienneteGrade() >= 3) {
            return 'Adjudant';
        }

        if ($grade == 'Adjudant' && $conditionsBase && $ancienneteGrade() >= 2) {
            return 'Adjudant-Chef';
        }

        if ($grade == 'Adjudant-Chef' && in_array('CIA', $certificatsObtenus) && in_array('BA1', $certificatsObtenus) && in_array('BA2', $certificatsObtenus) && $conditionsBase && $age() >= 45 && $ancienneteGrade() >= 2) {
            return 'Adjudant-Chef Major';
        }

        // Passage sous-officier → officier
        if (in_array('BA2', $certificatsObtenus)) {
            if (($grade == 'Adjudant-Chef' && $age() <= 45 && $ancienneteTotale() >= 15 && $ancienneteGrade() >= 2)
                || ($grade == 'Adjudant-Chef major' && $ancienneteGrade() >= 2)) {
                return 'Sous-lieutenant';
            }
        }

        return null;
    }

    /**
     * Calcule la date réelle où l'ancienneté est atteinte pour une promotion.
     */
    private function getDateAncienneteReelle($militaire, $gradeCible)
    {
        $gradeActuel = $militaire->grade_actuel;
        $dateDernierePromotion = $militaire->date_derniere_promotion;
        $dateEntreeService = $militaire->date_entree_service;
        
        // Lieutenant → Capitaine (3 ans)
        if ($gradeActuel == 'Lieutenant' && $gradeCible == 'Capitaine') {
            if ($dateDernierePromotion) {
                return Carbon::parse($dateDernierePromotion)->addYears(3);
            }
        }
        
        // Sous-lieutenant → Lieutenant (2 ans)
        if ($gradeActuel == 'Sous-lieutenant' && $gradeCible == 'Lieutenant') {
            if ($dateDernierePromotion) {
                return Carbon::parse($dateDernierePromotion)->addYears(2);
            }
        }
        
        // Capitaine → Commandant (3 ans)
        if ($gradeActuel == 'Capitaine' && $gradeCible == 'Commandant') {
            if ($dateDernierePromotion) {
                return Carbon::parse($dateDernierePromotion)->addYears(3);
            }
        }
        
        // Commandant → Lieutenant-colonel (3 ans)
        if ($gradeActuel == 'Commandant' && $gradeCible == 'Lieutenant-colonel') {
            if ($dateDernierePromotion) {
                return Carbon::parse($dateDernierePromotion)->addYears(3);
            }
        }
        
        // Lieutenant-colonel → Colonel (3 ans)
        if ($gradeActuel == 'Lieutenant-colonel' && $gradeCible == 'Colonel') {
            if ($dateDernierePromotion) {
                return Carbon::parse($dateDernierePromotion)->addYears(3);
            }
        }
        
        // Colonel → Colonel-Major (6 ans)
        if ($gradeActuel == 'Colonel' && $gradeCible == 'Colonel-Major') {
            if ($dateDernierePromotion) {
                return Carbon::parse($dateDernierePromotion)->addYears(6);
            }
        }
        
        // Soldat 1 → Caporal (5 ans après entrée)
        if ($gradeActuel == 'Soldat 1' && $gradeCible == 'Caporal') {
            if ($dateEntreeService) {
                return Carbon::parse($dateEntreeService)->addYears(5);
            }
        }
        
        // Caporal → Sergent (3 ans après CAT1)
        if ($gradeActuel == 'Caporal' && $gradeCible == 'Sergent') {
            $certifCAT1 = $militaire->certificats->where('niveau_certificat', 'CAT1')->first();
            if ($certifCAT1 && $certifCAT1->pivot->date_obtention) {
                return Carbon::parse($certifCAT1->pivot->date_obtention)->addYears(3);
            }
        }
        
        // Caporal → Caporal-chef (3 ans)
        if ($gradeActuel == 'Caporal' && $gradeCible == 'Caporal-chef') {
            if ($dateDernierePromotion) {
                return Carbon::parse($dateDernierePromotion)->addYears(3);
            }
        }
        
        // Sergent → Sergent-Chef (2 ans et 5 ans de service)
        if ($gradeActuel == 'Sergent' && $gradeCible == 'Sergent-Chef') {
            if ($dateDernierePromotion && $dateEntreeService) {
                $date2ansGrade = Carbon::parse($dateDernierePromotion)->addYears(2);
                $date5ansService = Carbon::parse($dateEntreeService)->addYears(5);
                return $date2ansGrade->max($date5ansService);
            }
        }
        
        // Sergent-Chef → Adjudant (3 ans)
        if ($gradeActuel == 'Sergent-Chef' && $gradeCible == 'Adjudant') {
            if ($dateDernierePromotion) {
                return Carbon::parse($dateDernierePromotion)->addYears(3);
            }
        }
        
        // Adjudant → Adjudant-Chef (2 ans)
        if ($gradeActuel == 'Adjudant' && $gradeCible == 'Adjudant-Chef') {
            if ($dateDernierePromotion) {
                return Carbon::parse($dateDernierePromotion)->addYears(2);
            }
        }
        
        // Adjudant-Chef → Adjudant-Chef Major (2 ans et 45 ans d'âge)
        if ($gradeActuel == 'Adjudant-Chef' && $gradeCible == 'Adjudant-Chef Major') {
            $dateNaissance = $militaire->date_naissance;
            if ($dateDernierePromotion && $dateNaissance) {
                $date2ansGrade = Carbon::parse($dateDernierePromotion)->addYears(2);
                $date45ansAge = Carbon::parse($dateNaissance)->addYears(45);
                return $date2ansGrade->max($date45ansAge);
            }
        }
        
        // Adjudant-Chef → Sous-lieutenant (2 ans)
        if ($gradeActuel == 'Adjudant-Chef' && $gradeCible == 'Sous-lieutenant') {
            if ($dateDernierePromotion) {
                return Carbon::parse($dateDernierePromotion)->addYears(2);
            }
        }
        
        return null;
    }

    // --- Méthodes d'export ---
    
    public function exportProposablesAnneeN()
    {
        $section = $this->getCachedSection('proposablesN');
        $result = ['annee' => Carbon::now()->year, 'proposables' => $section['data'], 'total' => $section['total']];
        return Excel::download(new ProposablesAnneeNExport($result), 'proposables_annee_' . $result['annee'] . '_' . Carbon::now()->format('Y_m_d') . '.xlsx');
    }

    public function exportProposablesAnneeN1()
    {
        $section = $this->getCachedSection('proposablesN1');
        $result = ['annee' => Carbon::now()->year + 1, 'proposables' => $section['data'], 'total' => $section['total']];
        return Excel::download(new ProposablesAnneeN1Export($result), 'proposables_annee_' . $result['annee'] . '_' . Carbon::now()->format('Y_m_d') . '.xlsx');
    }

    public function exportRetraitesAnneeN()
    {
        $section = $this->getCachedSection('retraitesN');
        $result = ['annee' => Carbon::now()->year, 'retraites' => $section['data'], 'total' => $section['total']];
        return Excel::download(new RetraitesAnneeNExport($result), 'retraites_annee_' . $result['annee'] . '_' . Carbon::now()->format('Y_m_d') . '.xlsx');
    }

    public function exportRetraitesAnneeN1()
    {
        $section = $this->getCachedSection('retraitesN1');
        $result = ['annee' => Carbon::now()->year + 1, 'retraites' => $section['data'], 'total' => $section['total']];
        return Excel::download(new RetraitesAnneeN1Export($result), 'retraites_annee_' . $result['annee'] . '_' . Carbon::now()->format('Y_m_d') . '.xlsx');
    }

    public function marquerAlerteVue(Alerte $alerte)
    {
        $alerte->update(['est_vue' => true]);

        Cache::forget('alertes:non_vues_count');
        Cache::forget('alertes:non_vues_count_gendarme');
        Cache::forget('v' . Militaire::getCacheVersion() . ':dashboard:statistiques_cards');
        Cache::forget('alertes:statistiques_globales');

        return request()->wantsJson() ? response()->json(['success' => true]) : redirect()->back()->with('success', 'Alerte marquée comme vue.');
    }
}
