<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Models\Militaire;
use App\Support\Distinctions;
use App\Support\SpaReferentiel;
use App\Models\Grade;
use App\Models\Region;
use App\Models\Unite;
use App\Models\Position;
use App\Models\Alerte;
use App\Models\Certificat;
use App\Models\Contrat;
use App\Models\CertificatDocument;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\MilitairesExport;
use App\Imports\MilitairesImport;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MilitaireController extends Controller
{
    public function index(Request $request)
    {
        $anneeN = Carbon::now()->year;
        $search = $request->filled('search') ? (string) $request->input('search') : null;
        $gradeVal = $request->filled('grade_id')
            ? $request->input('grade_id')
            : ($request->filled('grade') ? $request->input('grade') : null);
        $statutFilter = $request->filled('statut') ? (string) $request->input('statut') : 'actif';

        $idsN = $this->getIdsRetraitePourAnnee($anneeN);
        $idsN1 = $this->getIdsRetraitePourAnnee($anneeN + 1);

        $query = Militaire::query()
            ->leftJoin('grades as g_id', 'militaires.grade_id', '=', 'g_id.id')
            ->leftJoin('grades as g_nom', function ($join) {
                $join->whereNull('militaires.grade_id')
                     ->whereColumn('militaires.grade_actuel', 'g_nom.nom_grade');
            })
            ->search($search)
            ->filterGrade($gradeVal)
            ->filterStatut($statutFilter, $idsN, $idsN1);

        $statistiques = $this->computeIndexStats($search, $gradeVal, $statutFilter, $idsN, $idsN1);

        $query->withCount(['alertes' => fn($q) => $q->where('est_vue', false)])
              ->orderByRaw('COALESCE(g_id.ordre, g_nom.ordre, -1) DESC')
              ->orderBy('militaires.nom')
              ->orderBy('militaires.prenom');

        $now = Carbon::now();

        $militaires = $query->select([
                'militaires.id',
                'militaires.uuid',
                'militaires.matricule',
                'militaires.type_personnel',
                'militaires.nom',
                'militaires.prenom',
                'militaires.photo',
                'militaires.grade_id',
                'militaires.grade_actuel',
                'militaires.date_naissance',
                'militaires.date_entree_service',
                'militaires.date_derniere_promotion',
                'militaires.unite',
                'militaires.region',
                'militaires.specialite',
                'militaires.position_actuelle',
                'militaires.fonction_passee',
                'militaires.fonction_actuelle',
                'militaires.telephone',
                'militaires.sexe',
                'militaires.statut',
                'militaires.a_permis_conduire',
            ])
            ->paginate(20)
            ->withQueryString()
            ->through(function ($militaire) use ($now) {
                $dateRetraite = $militaire->calculerDateRetraite();
                $estEligibleRetraite = $dateRetraite && $dateRetraite->isFuture() && $now->diffInMonths($dateRetraite) <= 6;

                return [
                    'id' => $militaire->id,
                    'uuid' => $militaire->uuid,
                    'matricule' => $militaire->matricule,
                    'type_personnel' => $militaire->type_personnel ?? 'militaire',
                    'nom' => $militaire->nom,
                    'prenom' => $militaire->prenom,
                    'photo_url' => $militaire->photo_url,
                    'grade_actuel' => $militaire->grade_actuel,
                    'date_entree_service' => $militaire->date_entree_service?->format('d/m/Y'),
                    'date_derniere_promotion' => $militaire->date_derniere_promotion?->format('d/m/Y'),
                    'unite' => $militaire->unite,
                    'region' => $militaire->region,
                    'specialite' => $militaire->specialite,
                    'position_actuelle' => $militaire->position_actuelle,
                    'fonction_passee' => $militaire->fonction_passee,
                    'fonction_actuelle' => $militaire->fonction_actuelle,
                    'telephone' => $militaire->telephone,
                    'sexe' => $militaire->sexe,
                    'statut' => $militaire->statut,
                    'age' => $militaire->age,
                    'anciennete' => $militaire->anciennete,
                    'anciennete_service_label' => $militaire->anciennete_service_label,
                    'anciennete_grade' => $militaire->ancienneteGrade,
                    'anciennete_grade_label' => $militaire->anciennete_grade_label,
                    'a_permis_conduire' => $militaire->a_permis_conduire,
                    'alertes_count' => $militaire->alertes_count ?? 0,
                    'est_eligible_retraite' => $estEligibleRetraite,
                    'date_retraite' => $dateRetraite?->format('d/m/Y'),
                ];
            });

        $grades = Cache::remember('grades:ordered_desc', 300, fn() => Grade::orderBy('ordre', 'desc')->get());

        return Inertia::render('militaires/index', [
            'militaires'   => $militaires,
            'statistiques' => $statistiques,
            'filters'      => [
                'search' => $search,
                'grade'  => $gradeVal !== null ? (is_numeric($gradeVal) ? (int) $gradeVal : $gradeVal) : null,
                'statut' => $statutFilter,
            ],
            'grades'       => $grades,
        ]);
    }

    public function create()
    {
        $grades = Grade::orderBy('ordre')->get()->map(fn ($grade) => [
            'id' => $grade->id,
            'nom_grade' => $grade->nom_grade,
            'code_grade' => $grade->code_grade,
            'ordre' => $grade->ordre,
            'type_grade' => $grade->type_grade,
            'retraite_obligatoire' => $grade->retraite_obligatoire,
        ]);

        $certificats = Certificat::orderBy('id')->get()->map(fn ($certificat) => [
            'id' => $certificat->id,
            'nom_certificat' => $certificat->nom_certificat,
            'niveau_certificat' => $certificat->niveau_certificat,
        ]);

        return Inertia::render('militaires/create', array_merge([
            'grades' => $grades,
            'certificats' => $certificats,
        ], $this->getAffectationSelectOptions()));
    }

    /**
     * Construit les listes d'options d'affectation séparées par statut (Propres DTTIA vs Détachés vs Stage vs Formation).
     */
    private function getAffectationSelectOptions(): array
    {
        $v = Militaire::getCacheVersion();
        return Cache::remember("v{$v}:militaires:affectation_select_options", 600, function () {
            if (Schema::hasTable('regions') && Schema::hasTable('unites') && Schema::hasTable('positions')) {
                $regionsDb = Region::orderBy('ordre')->orderBy('code')->get();
                $regionOptions = $regionsDb->map(fn (Region $r) => [
                    'label' => $r->code,
                    'value' => $r->code,
                ])->values()->all();

                $unitesActives = Unite::with('region:id,code,nom')
                    ->where('est_operationnelle', true)
                    ->orderBy('nom')
                    ->get();

                // 1. Détachements groupés par tableau SPA
                $detGroupsMeta = [
                    'B' => 'Institutions & Commandements (Tableau B)',
                    'B1' => 'Structures & Organismes Spécialisés (Tableau B1)',
                    'B3' => 'Ministères & Organismes Civils / Partenaires (Tableau B3)',
                    'OTHER' => 'Autres positions de détachement',
                ];
                $detBuckets = ['B' => [], 'B1' => [], 'B3' => [], 'OTHER' => []];
                foreach ($unitesActives->where('categorie', 'detachement') as $u) {
                    $k = isset($detBuckets[$u->tableau_spa ?? '']) ? $u->tableau_spa : 'OTHER';
                    $detBuckets[$k][] = ['label' => $u->nom, 'value' => $u->nom];
                }
                $detachementUniteOptions = [];
                foreach ($detGroupsMeta as $k => $lbl) {
                    if (!empty($detBuckets[$k])) {
                        $detachementUniteOptions[] = ['label' => $lbl, 'items' => $detBuckets[$k]];
                    }
                }

                // 2. Stages & Formations (séparés)
                $stageItems = $unitesActives->where('categorie', 'stage')
                    ->map(fn (Unite $u) => ['label' => $u->nom, 'value' => $u->nom])->values()->all();
                $stageUniteOptions = !empty($stageItems)
                    ? [['label' => 'Positions de Stage', 'items' => $stageItems]]
                    : SpaReferentiel::unitesStageGroupedOptions();

                $formationItems = $unitesActives->where('categorie', 'formation')
                    ->map(fn (Unite $u) => ['label' => $u->nom, 'value' => $u->nom])->values()->all();
                $formationUniteOptions = !empty($formationItems)
                    ? [['label' => 'Écoles & Centres de Formation', 'items' => $formationItems]]
                    : SpaReferentiel::unitesFormationGroupedOptions();

                $detFormationItems = !empty($formationItems)
                    ? $formationItems
                    : ($formationUniteOptions[0]['items'] ?? []);
                if (!empty($detFormationItems)) {
                    $detachementUniteOptions[] = [
                        'label' => 'Écoles & Centres (Encadrement détaché — Tableau B2)',
                        'items' => $detFormationItems,
                    ];
                }

                // 3. Unités propres DTTIA réparties par les régions DRTTIA
                $dttiaByRegion = [];
                $dttiaGrouped = [];
                $dttiaToRegion = [];
                foreach ($regionsDb as $r) {
                    $rItems = $unitesActives
                        ->where('categorie', 'propre_dttia')
                        ->where('region_id', $r->id)
                        ->map(function (Unite $u) use ($r, &$dttiaToRegion) {
                            $dttiaToRegion[mb_strtolower(trim($u->nom))] = $r->code;
                            return ['label' => $u->nom, 'value' => $u->nom];
                        })->values()->all();
                    $groupLabel = $r->nom ?: $r->code;
                    $dttiaByRegion[$r->code] = [['label' => $groupLabel, 'items' => $rItems]];
                    $dttiaGrouped[] = ['label' => $groupLabel, 'items' => $rItems];
                }

                $unassignedDttia = $unitesActives->where('categorie', 'propre_dttia')->whereNull('region_id')
                    ->map(fn (Unite $u) => ['label' => $u->nom, 'value' => $u->nom])->values()->all();
                if (!empty($unassignedDttia)) {
                    $dttiaGrouped[] = ['label' => 'Autres unités DTTIA', 'items' => $unassignedDttia];
                }

                // 4. Positions administratives / opérationnelles
                $positionOptions = Position::where('est_active', true)
                    ->orderBy('nom')
                    ->pluck('nom')
                    ->all();

                return [
                    'regionOptions' => $regionOptions,
                    'uniteOptions' => SpaReferentiel::unitesGroupedOptions(),
                    'detachementUniteOptions' => $detachementUniteOptions,
                    'dttiaUniteOptions' => $dttiaGrouped,
                    'dttiaUniteOptionsByRegion' => $dttiaByRegion,
                    'dttiaUniteToRegionMap' => $dttiaToRegion,
                    'stageUniteOptions' => $stageUniteOptions,
                    'formationUniteOptions' => $formationUniteOptions,
                    'positionOptions' => $positionOptions,
                ];
            }

            $detacheUnites = Militaire::query()
                ->where(function ($q) {
                    $q->whereRaw("TRIM(LOWER(COALESCE(statut, ''))) IN ('détaché', 'detache')")
                      ->orWhereRaw("TRIM(LOWER(COALESCE(position_actuelle, ''))) IN ('en détachement', 'en detachement', 'détaché', 'detache')");
                })
                ->whereNotNull('unite')
                ->where('unite', '!=', '')
                ->distinct()
                ->orderBy('unite')
                ->pluck('unite')
                ->all();

            $actifRows = Militaire::query()
                ->filterStatut('propres_dttia')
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

            $dttiaRegionData = SpaReferentiel::unitesDttiaParRegionData($actifRows);

            return [
                'regionOptions' => SpaReferentiel::regionsOptions(),
                'uniteOptions' => SpaReferentiel::unitesGroupedOptions(),
                'detachementUniteOptions' => SpaReferentiel::unitesDetachementGroupedOptions($detacheUnites),
                'dttiaUniteOptions' => $dttiaRegionData['grouped'],
                'dttiaUniteOptionsByRegion' => $dttiaRegionData['byRegion'],
                'dttiaUniteToRegionMap' => $dttiaRegionData['uniteToRegion'],
                'stageUniteOptions' => SpaReferentiel::unitesStageGroupedOptions(),
                'formationUniteOptions' => SpaReferentiel::unitesFormationGroupedOptions(),
                'positionOptions' => ['En activité', 'En détachement', 'En stage', 'En formation', 'En mission', 'Otage', 'Porté disparu', 'En désertion', 'Procédure en cours'],
            ];
        });
    }

    public function store(Request $request)
    {
        $request->validate([
            'region' => 'nullable|string|max:150',
            'unite' => 'nullable|string|max:150',
            'affectations.*.region' => 'nullable|string|max:150',
            'affectations.*.unite' => 'nullable|string|max:150',
        ]);

        $isCivil = $request->input('type_personnel') === 'civil';

        if ($isCivil && !$request->filled('matricule')) {
            $request->merge([
                'matricule' => 'CIV-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid('', true), -5)),
            ]);
        }
        if ($isCivil && !$request->filled('grade_actuel')) {
            $request->merge(['grade_actuel' => 'CIVIL']);
        }

        $validated = $request->validate([
            'type_personnel' => 'nullable|string|in:militaire,civil',
            'matricule' => 'required|string|unique:militaires',
            'nom' => 'required|string|max:100',
            'prenom' => 'required|string|max:100',
            'date_naissance' => 'nullable|date',
            'lieu_naissance' => 'nullable|string|max:255',
            'date_entree_service' => 'nullable|date|before_or_equal:today',
            'grade_actuel' => $isCivil ? 'nullable|string' : 'required|string',
            'date_derniere_promotion' => 'nullable|date|before_or_equal:today',
            'date_deces' => 'nullable|date',
            'date_radiation' => 'nullable|date',
            'specialite' => 'nullable|string|max:200',
            'position_actuelle' => 'nullable|string|max:255',
            'fonction_passee' => 'nullable|string|max:255',
            'fonction_actuelle' => 'nullable|string|max:255',
            'telephone' => 'nullable|string|max:20',
            'sexe' => 'nullable|string|max:10',
            'groupe_sanguin' => 'nullable|string|max:10',
            'personne_a_contacter' => 'nullable|string|max:255',
            'telephone_personne_contacter' => 'nullable|string|max:20',
            'statut' => 'required|string',
            'a_permis_conduire' => 'nullable',
            'antecedent_judiciaire' => 'nullable',
            'antecedent_disciplinaire' => 'nullable',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $data = $this->extractData($request);

        $militaire = DB::transaction(function () use ($data, $request) {
            $m = Militaire::create($data);

            $this->syncAffectations($m, $request);

            if ($request->has('certificats')) {
                $this->syncCertificatsWithDocuments($m, $request->certificats);
            }

            return $m;
        });

        // Enregistrer l'action dans le journal
        if (auth()->check()) {
            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'Création',
                'description' => 'A ajouté le militaire : ' . $militaire->nom . ' ' . $militaire->prenom . ' (' . $militaire->matricule . ')',
                'ip_address' => request()->ip()
            ]);
        }

        $militaire->load('certificats');

        $this->verifierAlertes($militaire);

        $message = ($militaire->statut === 'retraité' && in_array(mb_strtolower(trim((string) $request->input('statut'))), Militaire::STATUTS_ACTIFS, true))
            ? 'Militaire ajouté avec le statut "Retraité" (limite d\'âge atteinte/dépassée).'
            : 'Militaire ajouté avec succès.';

        return redirect()->route('militaires.index')
            ->with('success', $message);
    }

    public function show(Militaire $militaire)
    {
        $militaire->load(['certificats', 'affectations' => function($q) {
            $q->orderBy('date_mutation', 'desc')->orderBy('id', 'desc');
        }, 'alertes' => function($q) {
            $q->orderBy('created_at', 'desc')->limit(10);
        }]);

        $plusRecenteAff = $militaire->affectations->sortByDesc('date_mutation')->first();

        $contratActif = $militaire->contrats()->where('statut', 'actif')->latest('date_debut')->first();

        $affectationsList = $militaire->affectations->sortByDesc('date_mutation')->values()->map(fn ($aff) => [
            'id' => $aff->id,
            'unite' => $aff->unite,
            'region' => $aff->region,
            'date_mutation' => $aff->date_mutation?->format('d/m/Y'),
            'date_mutation_raw' => $aff->date_mutation?->format('Y-m-d'),
        ])->toArray();

        if (empty($affectationsList) && ($militaire->unite || $militaire->region || $militaire->date_mutation)) {
            $affectationsList[] = [
                'id' => null,
                'unite' => $militaire->unite,
                'region' => $militaire->region,
                'date_mutation' => $militaire->date_mutation?->format('d/m/Y'),
                'date_mutation_raw' => $militaire->date_mutation?->format('Y-m-d'),
            ];
        }

        $alertes = $militaire->alertes->map(fn ($alerte) => [
            'id' => $alerte->id,
            'type_alerte' => $alerte->type_alerte,
            'message' => $alerte->message,
            'date_echeance' => $alerte->date_echeance?->format('d/m/Y'),
            'est_vue' => $alerte->est_vue,
            'created_at' => $alerte->created_at?->format('d/m/Y H:i'),
        ]);

        // Précharger les documents de certificats pour éliminer les requêtes N+1
        $pivotIds = $militaire->certificats->pluck('pivot.id')->filter()->all();
        $documentsByPivot = !empty($pivotIds)
            ? CertificatDocument::whereIn('militaire_certificat_id', $pivotIds)->get()->keyBy('militaire_certificat_id')
            : collect();

        $certificats = $militaire->certificats->map(function ($certificat) use ($documentsByPivot) {
            $document = $documentsByPivot->get($certificat->pivot->id);

            return [
                'id' => $certificat->id,
                'nom_certificat' => $certificat->nom_certificat,
                'niveau_certificat' => $certificat->niveau_certificat,
                'date_obtention' => $certificat->pivot->date_obtention
                    ? Carbon::parse($certificat->pivot->date_obtention)->format('d/m/Y')
                    : null,
                'document_uuid' => $document?->uuid,
                'document_nom' => $document?->nom_fichier,
            ];
        });

        $dateRetraite = $militaire->calculerDateRetraite();

        $militaireData = [
            'id' => $militaire->id,
            'uuid' => $militaire->uuid,
            'matricule' => $militaire->matricule,
            'type_personnel' => $militaire->type_personnel ?? 'militaire',
            'numero_nina' => $militaire->numero_nina,
            'photo' => $militaire->photo,
            'photo_url' => $militaire->photo_url,
            'nom' => $militaire->nom,
            'prenom' => $militaire->prenom,
            'date_naissance' => $militaire->date_naissance?->format('d/m/Y'),
            'lieu_naissance' => $militaire->lieu_naissance,
            'date_entree_service' => $militaire->date_entree_service?->format('d/m/Y'),
            'date_retraite' => $dateRetraite?->format('d/m/Y'),
            'grade_actuel' => $militaire->grade_actuel,
            'categorie' => $militaire->categorie,
            'date_derniere_promotion' => $militaire->date_derniere_promotion?->format('d/m/Y'),
            'specialite' => $militaire->specialite,
            'origine_formation' => $militaire->origine_formation,
            'position_actuelle' => $militaire->position_actuelle,
            'unite' => $militaire->unite,
            'region' => $militaire->region,
            'date_mutation' => $militaire->date_mutation?->format('d/m/Y'),
            'fonction_passee' => $militaire->fonction_passee,
            'fonction_actuelle' => $militaire->fonction_actuelle,
            'telephone' => $militaire->telephone,
            'sexe' => $militaire->sexe,
            'groupe_sanguin' => $militaire->groupe_sanguin,
            'taille' => $militaire->taille,
            'status_sanitaire' => $militaire->status_sanitaire,
            'engagement_ops' => $militaire->engagement_ops,
            'personne_a_contacter' => $militaire->personne_a_contacter,
            'telephone_personne_contacter' => $militaire->telephone_personne_contacter,
            'statut' => $militaire->statut,
            'a_permis_conduire' => $militaire->a_permis_conduire,
            'antecedent_judiciaire' => $militaire->antecedent_judiciaire,
            'antecedent_disciplinaire' => $militaire->antecedent_disciplinaire,
            'decorations' => $militaire->decorations,
            'diplomes_academiques' => $militaire->diplomes_academiques,
            'observations' => $militaire->observations,
            'date_deces' => $militaire->date_deces?->format('d/m/Y'),
            'date_radiation' => $militaire->date_radiation?->format('d/m/Y'),
            'circonstances_deces' => $militaire->circonstances_deces,
            'motif_radiation' => $militaire->motif_radiation,
            'reference_decision' => $militaire->reference_decision,
            'unite_transfert' => $militaire->unite_transfert,
            'motif_transfert' => $militaire->motif_transfert,
            'age' => $militaire->age,
            'anciennete' => $militaire->anciennete,
            'anciennete_service_label' => $militaire->anciennete_service_label,
            'anciennete_grade' => $militaire->ancienneteGrade,
            'anciennete_grade_label' => $militaire->anciennete_grade_label,
            'est_eligible_retraite' => $militaire->estEligibleRetraite(),
        ];

        return Inertia::render('militaires/show', [
            'militaire' => $militaireData,
            'affectations' => $affectationsList,
            'certificats' => $certificats,
            'alertes' => $alertes,
            'contratActif' => $contratActif ? [
                'id' => $contratActif->id,
                'date_debut' => $contratActif->date_debut?->format('d/m/Y'),
                'date_fin' => $contratActif->date_fin?->format('d/m/Y'),
                'duree_annees' => $contratActif->duree_annees,
                'statut' => $contratActif->statut,
            ] : null,
        ]);
    }

    public function edit(Militaire $militaire)
    {
        $militaire->load(['certificats', 'affectations']);
        $grades = Grade::orderBy('ordre')->get()->map(fn ($grade) => [
            'id' => $grade->id,
            'nom_grade' => $grade->nom_grade,
            'code_grade' => $grade->code_grade,
            'ordre' => $grade->ordre,
            'type_grade' => $grade->type_grade,
            'retraite_obligatoire' => $grade->retraite_obligatoire,
        ]);

        $certificats = Certificat::orderBy('id')->get()->map(fn ($certificat) => [
            'id' => $certificat->id,
            'nom_certificat' => $certificat->nom_certificat,
            'niveau_certificat' => $certificat->niveau_certificat,
        ]);

        $certificatsDuMilitaire = [];
        $pivotIds = $militaire->certificats->pluck('pivot.id')->filter()->all();
        $documentsByPivot = !empty($pivotIds)
            ? CertificatDocument::whereIn('militaire_certificat_id', $pivotIds)->get()->keyBy('militaire_certificat_id')
            : collect();

        foreach ($militaire->certificats as $certificat) {
            $document = $documentsByPivot->get($certificat->pivot->id);

            $certificatsDuMilitaire[$certificat->id] = [
                'obtenu' => true,
                'date_obtention' => $certificat->pivot->date_obtention
                    ? Carbon::parse($certificat->pivot->date_obtention)->format('Y-m-d')
                    : null,
                'document' => $document ? [
                    'id' => $document->id,
                    'nom_fichier' => $document->nom_fichier,
                ] : null,
            ];
        }

        $affectationsList = $militaire->affectations->map(fn ($aff) => [
            'unite' => $aff->unite ?? '',
            'region' => $aff->region ?? '',
            'date_mutation' => $aff->date_mutation?->format('Y-m-d') ?? '',
        ])->toArray();

        if (empty($affectationsList)) {
            $affectationsList = [
                [
                    'unite' => $militaire->unite ?? '',
                    'region' => $militaire->region ?? '',
                    'date_mutation' => $militaire->date_mutation?->format('Y-m-d') ?? '',
                ]
            ];
        }

        return Inertia::render('militaires/edit', array_merge([
            'militaire' => [
                'id' => $militaire->id,
                'uuid' => $militaire->uuid,
                'matricule' => $militaire->matricule,
                'type_personnel' => $militaire->type_personnel ?? 'militaire',
                'numero_nina' => $militaire->numero_nina,
                'photo' => $militaire->photo,
                'photo_url' => $militaire->photo_url,
                'nom' => $militaire->nom,
                'prenom' => $militaire->prenom,
                'date_naissance' => $militaire->date_naissance?->format('Y-m-d'),
                'lieu_naissance' => $militaire->lieu_naissance,
                'date_entree_service' => $militaire->date_entree_service?->format('Y-m-d'),
                'grade_actuel' => $militaire->grade_actuel,
                'categorie' => $militaire->categorie,
                'date_derniere_promotion' => $militaire->date_derniere_promotion?->format('Y-m-d'),
                'specialite' => $militaire->specialite,
                'origine_formation' => $militaire->origine_formation,
                'position_actuelle' => $militaire->position_actuelle,
                'unite' => $militaire->unite,
                'region' => $militaire->region,
                'date_mutation' => $militaire->date_mutation?->format('Y-m-d'),
                'fonction_passee' => $militaire->fonction_passee,
                'fonction_actuelle' => $militaire->fonction_actuelle,
                'telephone' => $militaire->telephone,
                'sexe' => $militaire->sexe,
                'groupe_sanguin' => $militaire->groupe_sanguin,
                'taille' => $militaire->taille,
                'status_sanitaire' => $militaire->status_sanitaire,
                'engagement_ops' => $militaire->engagement_ops,
                'personne_a_contacter' => $militaire->personne_a_contacter,
                'telephone_personne_contacter' => $militaire->telephone_personne_contacter,
                'statut' => $militaire->statut,
                'a_permis_conduire' => $militaire->a_permis_conduire,
                'antecedent_judiciaire' => $militaire->antecedent_judiciaire,
                'antecedent_disciplinaire' => $militaire->antecedent_disciplinaire,
                'decorations' => $militaire->decorations,
                'diplomes_academiques' => $militaire->diplomes_academiques,
                'observations' => $militaire->observations,
                'date_deces' => $militaire->date_deces?->format('Y-m-d'),
                'date_radiation' => $militaire->date_radiation?->format('Y-m-d'),
                'circonstances_deces' => $militaire->circonstances_deces,
                'motif_radiation' => $militaire->motif_radiation,
                'reference_decision' => $militaire->reference_decision,
                'unite_transfert' => $militaire->unite_transfert,
                'motif_transfert' => $militaire->motif_transfert,
            ],
            'affectations' => $affectationsList,
            'grades' => $grades,
            'certificats' => $certificats,
            'certificats_du_militaire' => $certificatsDuMilitaire,
        ], $this->getAffectationSelectOptions()));
    }

    public function update(Request $request, Militaire $militaire)
    {
        $request->validate([
            'region' => 'nullable|string|max:150',
            'unite' => 'nullable|string|max:150',
            'affectations.*.region' => 'nullable|string|max:150',
            'affectations.*.unite' => 'nullable|string|max:150',
        ]);

        $isCivil = $request->input('type_personnel') === 'civil';

        if ($isCivil && !$request->filled('matricule')) {
            $request->merge([
                'matricule' => $militaire->matricule ?: ('CIV-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid('', true), -5))),
            ]);
        }
        if ($isCivil && !$request->filled('grade_actuel')) {
            $request->merge(['grade_actuel' => 'CIVIL']);
        }

        $validated = $request->validate([
            'type_personnel' => 'nullable|string|in:militaire,civil',
            'matricule' => 'required|string|unique:militaires,matricule,' . $militaire->id,
            'nom' => 'required|string|max:100',
            'prenom' => 'required|string|max:100',
            'date_naissance' => 'nullable|date',
            'lieu_naissance' => 'nullable|string|max:255',
            'date_entree_service' => 'nullable|date',
            'grade_actuel' => $isCivil ? 'nullable|string' : 'required|string',
            'date_derniere_promotion' => 'nullable|date',
            'date_deces' => 'nullable|date',
            'date_radiation' => 'nullable|date',
            'specialite' => 'nullable|string|max:200',
            'position_actuelle' => 'nullable|string|max:255',
            'fonction_passee' => 'nullable|string|max:255',
            'fonction_actuelle' => 'nullable|string|max:255',
            'telephone' => 'nullable|string|max:20',
            'sexe' => 'nullable|string|max:10',
            'groupe_sanguin' => 'nullable|string|max:10',
            'personne_a_contacter' => 'nullable|string|max:255',
            'telephone_personne_contacter' => 'nullable|string|max:20',
            'statut' => 'required|string',
            'a_permis_conduire' => 'nullable',
            'antecedent_judiciaire' => 'nullable',
            'antecedent_disciplinaire' => 'nullable',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $data = $this->extractData($request, $militaire);

        DB::transaction(function () use ($militaire, $data, $request) {
            $militaire->update($data);

            $this->syncAffectations($militaire, $request);

            if ($request->has('certificats')) {
                $this->syncCertificatsWithDocuments($militaire, $request->certificats);
            }
        });

        $militaire->load('certificats');

        $this->verifierAlertes($militaire);

        // Enregistrer l'action dans le journal
        if (auth()->check()) {
            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'Modification',
                'description' => 'A modifié le militaire : ' . $militaire->nom . ' ' . $militaire->prenom . ' (' . $militaire->matricule . ')',
                'ip_address' => request()->ip()
            ]);
        }

        $message = ($militaire->statut === 'retraité' && in_array(mb_strtolower(trim((string) $request->input('statut'))), Militaire::STATUTS_ACTIFS, true))
            ? 'Militaire mis à jour avec le statut "Retraité" (limite d\'âge atteinte/dépassée).'
            : 'Militaire mis à jour avec succès.';

        return redirect()->route('militaires.show', $militaire)
            ->with('success', $message);
    }

    public function destroy(Militaire $militaire)
    {
        $nom_complet = $militaire->nom . ' ' . $militaire->prenom . ' (' . $militaire->matricule . ')';
        $militaire->delete();
        
        // Enregistrer l'action dans le journal
        if (auth()->check()) {
            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'Suppression',
                'description' => 'A supprimé le militaire : ' . $nom_complet,
                'ip_address' => request()->ip()
            ]);
        }
        
        return redirect()->route('militaires.index')
            ->with('success', 'Militaire supprimé avec succès.');
    }

    public function exportTemplate()
    {
        $headers = \App\Imports\MilitairesImport::getTemplateHeaders();
        $exampleRow = \App\Imports\MilitairesImport::getTemplateExampleRow();

        return Excel::download(
            new \App\Exports\MilitairesTemplateExport($headers, $exampleRow),
            'modele_militaires.xlsx'
        );
    }

    public function export(Request $request)
    {
        $search = $request->input('search');
        $grade = $request->input('grade');
        $statut = $request->input('statut');

        \Log::info('📊 Export reçu - paramètres bruts :', $request->all());

        $search = ($search && $search !== 'null') ? $search : null;
        $grade = ($grade && $grade !== 'null') ? $grade : null;
        $statut = ($statut && $statut !== 'null') ? $statut : null;

        \Log::info('🎯 Paramètres après nettoyage :', [
            'search' => $search,
            'grade' => $grade,
            'statut' => $statut
        ]);

        if ($grade) {
            $count = Militaire::where('grade_actuel', $grade)->count();
            \Log::info('📊 Nombre de militaires avec grade "' . $grade . '" : ' . $count);
        }

        $anneeN = \Carbon\Carbon::now()->year;
        $anneeN1 = $anneeN + 1;
        $idsN = $this->getIdsRetraitePourAnnee($anneeN);
        $idsN1 = $this->getIdsRetraitePourAnnee($anneeN1);

        return Excel::download(
            new MilitairesExport($search, $grade, $statut, $idsN, $idsN1),
            'militaires_' . date('Y-m-d') . '.xlsx'
        );
    }

    // =========================================================
    // MÉTHODES PRIVÉES
    // =========================================================

    private function extractData(Request $request, ?Militaire $militaire = null): array
    {
        $fields = [
            'matricule', 'type_personnel', 'numero_nina',
            'nom', 'prenom', 'date_naissance', 'lieu_naissance', 'date_entree_service',
            'grade_actuel', 'categorie', 'date_derniere_promotion',
            'specialite', 'origine_formation', 'statut',
            'position_actuelle', 'unite', 'region', 'date_mutation',
            'fonction_passee', 'fonction_actuelle',
            'telephone', 'sexe', 'groupe_sanguin', 'taille', 'status_sanitaire', 'engagement_ops',
            'personne_a_contacter', 'telephone_personne_contacter',
            'decorations', 'diplomes_academiques', 'observations',
            'date_deces', 'date_radiation', 'circonstances_deces', 'motif_radiation', 'reference_decision',
            'unite_transfert', 'motif_transfert'
        ];

        $data = [];
        foreach ($fields as $field) {
            if ($request->has($field)) {
                $val = $request->input($field);
                if (isset(Distinctions::CHAMPS[$field])) {
                    // Nom, date d'obtention et école (diplômes) ou lieu (décorations)
                    $data[$field] = Distinctions::normaliser($val, Distinctions::CHAMPS[$field]);
                } else {
                    $data[$field] = ($val === '' || $val === 'null' || $val === null) ? null : $val;
                }
            }
        }

        // Gestion de la photo d'identité
        if ($request->hasFile('photo')) {
            if ($militaire && $militaire->photo && Storage::disk('public')->exists($militaire->photo)) {
                Storage::disk('public')->delete($militaire->photo);
            }
            $data['photo'] = $request->file('photo')->store('militaires/photos', 'public');
        } elseif ($request->boolean('supprimer_photo') && $militaire && $militaire->photo) {
            if ($militaire->photo && Storage::disk('public')->exists($militaire->photo)) {
                Storage::disk('public')->delete($militaire->photo);
            }
            $data['photo'] = null;
        }

        $booleanFields = [
            'a_fait_cat1', 'a_fait_cat2', 'a_fait_cia', 'a_fait_ba1', 'a_fait_ba2',
            'a_fait_bmp1', 'a_fait_bmp2', 'a_fait_bs', 'a_fait_ct2',
            'a_fait_apli', 'a_fait_cfcu', 'a_fait_cem',
            'a_fait_certificat_etat_major', 'a_fait_ecole_guerre',
            'a_permis_conduire', 'antecedent_judiciaire', 'antecedent_disciplinaire'
        ];

        foreach ($booleanFields as $field) {
            if ($request->has($field)) {
                $data[$field] = $request->boolean($field);
            }
        }

        // Gestion dédiée du personnel civil
        if (($data['type_personnel'] ?? 'militaire') === 'civil') {
            $data['type_personnel'] = 'civil';
            $data['grade_actuel'] = 'CIVIL';
            $data['grade_id'] = null;
            $data['categorie'] = 'Personnel Civil';
        } else {
            $data['type_personnel'] = 'militaire';
            // Déduction automatique de la catégorie statutaire si le grade est connu et la catégorie non fournie
            if (empty($data['categorie']) && !empty($data['grade_actuel'])) {
                $grade = Grade::where('nom_grade', $data['grade_actuel'])
                    ->orWhere('code_grade', $data['grade_actuel'])
                    ->first();
                $data['categorie'] = $grade ? $grade->categorie_statutaire : Grade::determinerCategorie($data['grade_actuel']);
            }
        }

        // Sécurisation stricte : filtrer selon les colonnes réellement présentes dans la table SQL
        $existingColumns = \Illuminate\Support\Facades\Schema::getColumnListing('militaires');
        return array_intersect_key($data, array_flip($existingColumns));
    }

    /**
     * Synchronise les affectations multiples du militaire.
     */
    private function syncAffectations(Militaire $militaire, Request $request): void
    {
        $affectationsData = $request->input('affectations');
        if (is_string($affectationsData)) {
            $affectationsData = json_decode($affectationsData, true);
        }

        if (is_array($affectationsData) && !empty($affectationsData)) {
            $militaire->affectations()->delete();
            $createdAffectations = [];
            foreach ($affectationsData as $item) {
                if (empty($item['unite']) && empty($item['region']) && empty($item['date_mutation'])) {
                    continue;
                }
                $aff = $militaire->affectations()->create([
                    'unite' => !empty($item['unite']) ? $item['unite'] : null,
                    'region' => !empty($item['region']) ? $item['region'] : null,
                    'date_mutation' => !empty($item['date_mutation']) ? Carbon::parse($item['date_mutation']) : null,
                ]);
                $createdAffectations[] = $aff;
            }

            // Déterminer l'affectation la plus récente (par date_mutation DESC)
            $affectationPlusRecente = null;
            if (!empty($createdAffectations)) {
                usort($createdAffectations, function ($a, $b) {
                    if (!$a->date_mutation && !$b->date_mutation) return 0;
                    if (!$a->date_mutation) return 1;
                    if (!$b->date_mutation) return -1;
                    return $b->date_mutation->timestamp <=> $a->date_mutation->timestamp;
                });
                $affectationPlusRecente = $createdAffectations[0];
            }

            if ($affectationPlusRecente) {
                $militaire->update([
                    'unite' => $affectationPlusRecente->unite,
                    'region' => $affectationPlusRecente->region,
                    'date_mutation' => $affectationPlusRecente->date_mutation,
                ]);
            }
        } elseif ($militaire->unite || $militaire->region || $militaire->date_mutation) {
            if ($militaire->affectations()->count() === 0) {
                $militaire->affectations()->create([
                    'unite' => $militaire->unite,
                    'region' => $militaire->region,
                    'date_mutation' => $militaire->date_mutation,
                ]);
            }
        }
    }

    /**
     * Synchronise les certificats et gère les documents de manière sécurisée sans supprimer les ID pivot existants.
     */
    private function syncCertificatsWithDocuments(Militaire $militaire, array $certificatsData)
    {
        $existingCertificats = \DB::table('certificat_militaire')
            ->where('militaire_id', $militaire->id)
            ->pluck('id', 'certificat_id')
            ->toArray();

        foreach ($certificatsData as $certificatId => $data) {
            $certificatId = (int) $certificatId;
            $obtenu = isset($data['obtenu']) && ($data['obtenu'] === '1' || $data['obtenu'] === 1 || $data['obtenu'] === true || $data['obtenu'] === 'true');

            if ($obtenu) {
                $dateObtention = (!empty($data['date_obtention']) && $data['date_obtention'] !== 'null') ? $data['date_obtention'] : null;

                if (isset($existingCertificats[$certificatId])) {
                    $pivotId = $existingCertificats[$certificatId];
                    \DB::table('certificat_militaire')
                        ->where('id', $pivotId)
                        ->update([
                            'date_obtention' => $dateObtention,
                            'updated_at' => now(),
                        ]);
                } else {
                    $militaire->certificats()->attach($certificatId, [
                        'date_obtention' => $dateObtention,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $pivotId = \DB::table('certificat_militaire')
                        ->where('militaire_id', $militaire->id)
                        ->where('certificat_id', $certificatId)
                        ->value('id');
                }

                if (isset($data['document']) && $data['document']) {
                    $this->handleCertificatDocument($pivotId, $data['document']);
                }
            } else {
                if (isset($existingCertificats[$certificatId])) {
                    $pivotId = $existingCertificats[$certificatId];
                    $existingDoc = CertificatDocument::where('militaire_certificat_id', $pivotId)->first();
                    if ($existingDoc) {
                        if (Storage::disk('public')->exists($existingDoc->chemin_fichier)) {
                            Storage::disk('public')->delete($existingDoc->chemin_fichier);
                        }
                        $existingDoc->delete();
                    }
                    \DB::table('certificat_militaire')->where('id', $pivotId)->delete();
                }
            }
        }
    }

    /**
     * Gère l'upload/suppression des documents de façon sécurisée (stockage privé et validation)
     */
    private function handleCertificatDocument($pivotId, $documentData)
    {
        // Si le document est null ou false, supprimer l'existant
        if (!$documentData) {
            $existingDoc = CertificatDocument::where('militaire_certificat_id', $pivotId)->first();
            if ($existingDoc) {
                if (Storage::disk('local')->exists($existingDoc->chemin_fichier)) {
                    Storage::disk('local')->delete($existingDoc->chemin_fichier);
                }
                if (Storage::disk('public')->exists($existingDoc->chemin_fichier)) {
                    Storage::disk('public')->delete($existingDoc->chemin_fichier);
                }
                $existingDoc->delete();
            }
            return;
        }

        // Si c'est un fichier uploadé
        if (is_array($documentData) && isset($documentData['file'])) {
            $file = $documentData['file'];
        } elseif ($documentData instanceof \Illuminate\Http\UploadedFile) {
            $file = $documentData;
        } else {
            return;
        }

        // Validation défensive du type et de la taille du fichier
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType();

        $allowedMimes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/octet-stream'
        ];

        if (!in_array($ext, $allowedExtensions) || !in_array($mime, $allowedMimes)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'certificats' => "Type de document non autorisé ({$ext}). Seuls les formats PDF, JPG, PNG et DOCX sont autorisés."
            ]);
        }

        if ($file->getSize() > 10 * 1024 * 1024) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'certificats' => "Le document dépasse la taille maximale autorisée de 10 Mo."
            ]);
        }

        // Supprimer l'ancien document s'il existe
        $existingDoc = CertificatDocument::where('militaire_certificat_id', $pivotId)->first();
        if ($existingDoc) {
            if (Storage::disk('local')->exists($existingDoc->chemin_fichier)) {
                Storage::disk('local')->delete($existingDoc->chemin_fichier);
            }
            if (Storage::disk('public')->exists($existingDoc->chemin_fichier)) {
                Storage::disk('public')->delete($existingDoc->chemin_fichier);
            }
            $existingDoc->delete();
        }

        // Enregistrer le nouveau document dans le stockage local PRIVÉ (non exposé publiquement)
        $path = $file->store('certificats_documents', 'local');

        CertificatDocument::create([
            'militaire_certificat_id' => $pivotId,
            'nom_fichier' => $file->getClientOriginalName(),
            'chemin_fichier' => $path,
            'type_fichier' => $file->getMimeType(),
            'taille' => $file->getSize(),
        ]);
    }

    /**
     * Nettoie les documents orphelins
     */
    public function verifierAlertes(Militaire $militaire, bool $enLot = false, ?array &$buffer = null, $now = null)
    {
        if ($militaire->type_personnel === 'civil') {
            if (!$enLot) {
                Alerte::where('militaire_id', $militaire->id)->delete();
            }
            return;
        }
        $this->verifierPromotions($militaire, $enLot, $buffer, $now);
        $this->verifierFormations($militaire, $enLot, $buffer, $now);
        $this->verifierRetraite($militaire, $enLot, $buffer, $now);
        $this->verifierAlerteContrat($militaire, $enLot, $buffer, $now);
        // Les alertes mutations sont réservées à la Gendarmerie : nettoyer toute alerte résiduelle
        if (!$enLot) {
            Alerte::where('militaire_id', $militaire->id)->where('type_alerte', 'mutation')->delete();
        }
    }

    /**
     * Vérifier et créer l'alerte contrat pour un militaire
     */
    private function verifierAlerteContrat(Militaire $militaire, bool $enLot = false, ?array &$buffer = null, $now = null): void
    {
        if (!$militaire->estEnActivite()) {
            if (!$enLot) {
                Alerte::where('militaire_id', $militaire->id)->where('type_alerte', 'contrat')->delete();
            }
            return;
        }

        $gradesEligibles = [
            'Soldat 2', 'Soldat 1', 'Caporal', 'Caporal-chef',
            'Sergent', 'Sergent-Chef', 'Adjudant', 'Adjudant-Chef', 'Major',
            'Sapeur 1ère classe'
        ];

        if (!in_array($militaire->grade_actuel, $gradesEligibles)) {
            return;
        }

        $currentNow = $now ?? now();

        // Si le militaire a un contrat actif dont la fin est dans plus de 6 mois, pas d'alerte de renouvellement
        $contratActif = $militaire->relationLoaded('contratActif') && $militaire->contratActif
            ? $militaire->contratActif
            : ($militaire->relationLoaded('contrats')
                ? $militaire->contrats->filter(fn($c) => trim(strtolower($c->statut ?? '')) === 'actif')->sortByDesc('date_debut')->first()
                : $militaire->contrats()->where('statut', 'actif')->latest('date_debut')->first());

        if ($contratActif && $contratActif->date_fin) {
            $dateFin = $contratActif->date_fin instanceof Carbon ? $contratActif->date_fin : Carbon::parse($contratActif->date_fin);
            if ($dateFin->isFuture() && $dateFin->diffInDays($currentNow) > 180) {
                if (!$enLot) {
                    Alerte::where('militaire_id', $militaire->id)
                        ->where('type_alerte', 'contrat')
                        ->delete();
                }
                return;
            }
        }

        // Calcul des années de service si date d'entrée présente
        $dateEntree = $militaire->date_entree_service ? ($militaire->date_entree_service instanceof Carbon ? $militaire->date_entree_service : Carbon::parse($militaire->date_entree_service)) : null;
        $serviceYears = $dateEntree 
            ? (int) floor($dateEntree->diffInYears($currentNow))
            : null;

        // Si la date d'entrée est renseignée mais le militaire a moins de 5 ans de service et pas de contrat actif à renouveler
        if ($serviceYears !== null && $serviceYears < 5 && !$contratActif) {
            if (!$enLot) {
                Alerte::where('militaire_id', $militaire->id)
                    ->where('type_alerte', 'contrat')
                    ->delete();
            }
            return;
        }

        if (!$enLot) {
            Alerte::where('militaire_id', $militaire->id)
                ->where('type_alerte', 'contrat')
                ->delete();
        }

        $message = ($serviceYears !== null && $serviceYears > 0)
            ? "Renouvellement de contrat requis pour {$militaire->prenom} {$militaire->nom} ({$serviceYears} ans de service) - Grade: {$militaire->grade_actuel}"
            : "Régularisation / Renouvellement de contrat requis pour {$militaire->prenom} {$militaire->nom} (sans contrat actif) - Grade: {$militaire->grade_actuel}";

        $this->creerAlerte($militaire, 'contrat', $message, $contratActif?->date_fin ?? $currentNow->copy()->addMonths(6), $enLot, $buffer, $currentNow);
    }

    private function getDateProposition()
    {
        $annee = Carbon::now()->year;
        return Carbon::create($annee, 12, 31, 23, 59, 59);
    }

    private function getDateAnciennetePromotion(Militaire $militaire, string $gradeCible)
    {
        $gradeActuel = $militaire->grade_actuel;
        // Normalisation pour équivalences de grades
        if ($gradeActuel === 'Sapeur 1ère classe') {
            $gradeActuel = 'Soldat 1';
        } elseif ($gradeActuel === 'Commissaire') {
            $gradeActuel = 'Lieutenant';
        }
        $dateDernierePromotion = $militaire->date_derniere_promotion;
        $dateEntreeService = $militaire->date_entree_service;

        $regles = [
            'Caporal'          => ['grade' => 'Soldat 1',         'annees' => 5, 'base' => 'entree'],
            'Sergent'          => ['grade' => 'Caporal',          'annees' => 3, 'base' => 'promotion'],
            'Sergent-Chef'     => ['grade' => 'Sergent',          'annees' => 2, 'base' => 'promotion'],
            'Adjudant'         => ['grade' => 'Sergent-Chef',     'annees' => 3, 'base' => 'promotion'],
            'Adjudant-Chef'    => ['grade' => 'Adjudant',         'annees' => 2, 'base' => 'promotion'],
            'Lieutenant'       => ['grade' => 'Sous-lieutenant',  'annees' => 2, 'base' => 'promotion'],
            'Capitaine'        => ['grade' => 'Lieutenant',       'annees' => 3, 'base' => 'promotion'],
            'Commandant'       => ['grade' => 'Capitaine',        'annees' => 3, 'base' => 'promotion'],
            'Lieutenant-colonel' => ['grade' => 'Commandant',    'annees' => 3, 'base' => 'promotion'],
            'Colonel'          => ['grade' => 'Lieutenant-colonel','annees' => 3, 'base' => 'promotion'],
            'Colonel-Major'    => ['grade' => 'Colonel',          'annees' => 6, 'base' => 'promotion'],
        ];

        foreach ($regles as $cible => $regle) {
            if ($cible === $gradeCible && $regle['grade'] === $gradeActuel) {
                if ($regle['base'] === 'entree' && $dateEntreeService) {
                    return Carbon::parse($dateEntreeService)->addYears($regle['annees']);
                } elseif ($regle['base'] === 'promotion' && $dateDernierePromotion) {
                    return Carbon::parse($dateDernierePromotion)->addYears($regle['annees']);
                }
            }
        }

        return null;
    }

    /**
     * Vérifie les promotions et supprime les alertes si la promotion est obtenue
     */
    private function verifierPromotions(Militaire $militaire, bool $enLot = false, ?array &$buffer = null, $now = null): void
    {
        if (!$militaire->estEnActivite()) return;

        $grade = $militaire->grade_actuel;
        // Normalisation pour équivalences de grades
        if ($grade === 'Sapeur 1ère classe') {
            $grade = 'Soldat 1';
        } elseif ($grade === 'Commissaire') {
            $grade = 'Lieutenant';
        }
        
        $age = $militaire->age;
        $ancienneteGrade = $militaire->ancienneteGrade;
        $conditionsBase = !$militaire->antecedent_judiciaire && !$militaire->antecedent_disciplinaire;
        $certificatsObtenus = $militaire->relationLoaded('certificats')
            ? $militaire->certificats->pluck('niveau_certificat')->toArray()
            : $militaire->certificats()->pluck('niveau_certificat')->toArray();

        // Suppression en lot uniquement des alertes de promotion non lues pour préserver celles déjà consultées
        if (!$enLot) {
            Alerte::where('militaire_id', $militaire->id)
                ->where('type_alerte', 'promotion')
                ->where('est_vue', false)
                ->delete();
        }

        $dateProposition = $this->getDateProposition();

        // Créer les alertes de promotion
        if ($grade == 'Soldat 1' && in_array('CAT1', $certificatsObtenus) && $conditionsBase && $militaire->anciennete >= 5) {
            $dateAnciennete = Carbon::parse($militaire->date_entree_service)->addYears(5);
            $this->creerAlertePromotion($militaire, 'Caporal', $dateProposition, $dateAnciennete, $enLot, $buffer, $now);
        }

        if ($grade == 'Caporal' && in_array('CAT1', $certificatsObtenus) && in_array('CAT2', $certificatsObtenus) && $conditionsBase) {
            $certifCAT1 = $militaire->relationLoaded('certificats')
                ? $militaire->certificats->where('niveau_certificat', 'CAT1')->first()
                : $militaire->certificats()->where('niveau_certificat', 'CAT1')->first();
            $dateAnciennete = null;
            if ($certifCAT1 && $certifCAT1->pivot->date_obtention) {
                $dateAnciennete = Carbon::parse($certifCAT1->pivot->date_obtention)->addYears(3);
            }
            $this->creerAlertePromotion($militaire, 'Sergent', $dateProposition, $dateAnciennete, $enLot, $buffer, $now);
        }

        $calcDateAnciennete = function ($annees) use ($militaire) {
            $ref = $militaire->date_derniere_promotion ?? $militaire->date_grade_actuel ?? $militaire->date_entree_service;
            return $ref ? Carbon::parse($ref)->addYears($annees) : null;
        };

        if ($grade == 'Caporal' && in_array('CAT1', $certificatsObtenus) && !in_array('CAT2', $certificatsObtenus) && $age >= 47 && $ancienneteGrade >= 3 && $conditionsBase) {
            $dateAnciennete = $calcDateAnciennete(3);
            $this->creerAlertePromotion($militaire, 'Caporal-chef', $dateProposition, $dateAnciennete, $enLot, $buffer, $now);
        }

        if ($grade == 'Sergent' && $conditionsBase && $ancienneteGrade >= 2 && $militaire->anciennete >= 5) {
            $dateAnciennete = $calcDateAnciennete(2);
            $this->creerAlertePromotion($militaire, 'Sergent-Chef', $dateProposition, $dateAnciennete, $enLot, $buffer, $now);
        }

        if ($grade == 'Sergent-Chef' && $conditionsBase && $ancienneteGrade >= 3) {
            $dateAnciennete = $calcDateAnciennete(3);
            $this->creerAlertePromotion($militaire, 'Adjudant', $dateProposition, $dateAnciennete, $enLot, $buffer, $now);
        }

        if ($grade == 'Adjudant' && $conditionsBase && $ancienneteGrade >= 2) {
            $dateAnciennete = $calcDateAnciennete(2);
            $this->creerAlertePromotion($militaire, 'Adjudant-Chef', $dateProposition, $dateAnciennete, $enLot, $buffer, $now);
        }

        if ($grade == 'Sous-lieutenant' && $ancienneteGrade >= 2) {
            $dateAnciennete = $calcDateAnciennete(2);
            $this->creerAlertePromotion($militaire, 'Lieutenant', $dateProposition, $dateAnciennete, $enLot, $buffer, $now);
        }

        if ($grade == 'Lieutenant' && $ancienneteGrade >= 3) {
            $dateAnciennete = $calcDateAnciennete(3);
            $this->creerAlertePromotion($militaire, 'Capitaine', $dateProposition, $dateAnciennete, $enLot, $buffer, $now);
        }

        if ($grade == 'Capitaine' && $ancienneteGrade >= 3) {
            $dateAnciennete = $calcDateAnciennete(3);
            $this->creerAlertePromotion($militaire, 'Commandant', $dateProposition, $dateAnciennete, $enLot, $buffer, $now);
        }

        if ($grade == 'Commandant' && $ancienneteGrade >= 3) {
            $dateAnciennete = $calcDateAnciennete(3);
            $this->creerAlertePromotion($militaire, 'Lieutenant-colonel', $dateProposition, $dateAnciennete, $enLot, $buffer, $now);
        }

        if ($grade == 'Lieutenant-colonel' && $ancienneteGrade >= 3) {
            $dateAnciennete = $calcDateAnciennete(3);
            $this->creerAlertePromotion($militaire, 'Colonel', $dateProposition, $dateAnciennete, $enLot, $buffer, $now);
        }

        if ($grade == 'Colonel' && $ancienneteGrade >= 6) {
            $dateAnciennete = $calcDateAnciennete(6);
            $this->creerAlertePromotion($militaire, 'Colonel-Major', $dateProposition, $dateAnciennete, $enLot, $buffer, $now);
        }
    }

    /**
     * Vérifie les formations - SUPPRIME TOUJOURS LES ALERTES AVANT D'EN CRÉER
     */
    private function verifierFormations(Militaire $militaire, bool $enLot = false, ?array &$buffer = null, $now = null): void
    {
        if (!$militaire->estEnActivite()) return;

        $grade = $militaire->grade_actuel;
        $age = $militaire->age;
        $anciennete = $militaire->anciennete;
        $ancienneteGrade = $militaire->ancienneteGrade;
        $certificatsObtenus = $militaire->relationLoaded('certificats')
            ? $militaire->certificats->pluck('niveau_certificat')->toArray()
            : $militaire->certificats()->pluck('niveau_certificat')->toArray();
        $conditionsBase = !$militaire->antecedent_judiciaire && !$militaire->antecedent_disciplinaire;
        $dateProposition = $this->getDateProposition();

        // Suppression en lot uniquement des alertes de formation non lues
        if (!$enLot) {
            Alerte::where('militaire_id', $militaire->id)
                ->where('type_alerte', 'formation')
                ->where('est_vue', false)
                ->delete();
        }

        // 1. APLI
        if (!in_array('APLI', $certificatsObtenus)) {
            if (in_array($grade, ['Sous-lieutenant', 'Lieutenant', 'Capitaine']) && !in_array('CFCU', $certificatsObtenus) && $age <= 50) {
                $this->creerAlerteFormation($militaire, 'APLI', "Cour d'Application", $dateProposition, null, $enLot, $buffer, $now);
            }
        }

        // 2. CFCU
        if (!in_array('CFCU', $certificatsObtenus)) {
            if (in_array($grade, ['Lieutenant', 'Capitaine'])) {
                if ($grade == 'Capitaine' || in_array('APLI', $certificatsObtenus)) {
                    $this->creerAlerteFormation($militaire, 'CFCU', "Cour des Futurs Commandants d'Unité", $dateProposition, null, $enLot, $buffer, $now);
                }
            }
        }

        // 3. CAT1
        if (!in_array('CAT1', $certificatsObtenus)) {
            if (in_array($grade, ['Soldat 2', 'Soldat 1']) && $ancienneteGrade >= 5 && $conditionsBase) {
                $dateConditions = Carbon::parse($militaire->date_entree_service)->addYears(5);
                $this->creerAlerteFormation($militaire, 'CAT1', "Certificat d'Aptitude Technique Niveau 1", $dateProposition, $dateConditions, $enLot, $buffer, $now);
            }
        }

        // 4. CAT2
        if (!in_array('CAT2', $certificatsObtenus)) {
            if ($grade == 'Caporal' && $age < 47 && $ancienneteGrade >= 3 && $conditionsBase && in_array('CAT1', $certificatsObtenus)) {
                $certifCAT1 = $militaire->relationLoaded('certificats')
                    ? $militaire->certificats->where('niveau_certificat', 'CAT1')->first()
                    : $militaire->certificats()->where('niveau_certificat', 'CAT1')->first();
                $dateConditions = null;
                if ($certifCAT1 && $certifCAT1->pivot->date_obtention) {
                    $dateConditions = Carbon::parse($certifCAT1->pivot->date_obtention)->addYears(3);
                }
                $this->creerAlerteFormation($militaire, 'CAT2', "Certificat d'Aptitude Technique Niveau 2", $dateProposition, $dateConditions, $enLot, $buffer, $now);
            }
        }

        // 5. CIA
        if (!in_array('CIA', $certificatsObtenus)) {
            if (in_array($grade, ['Sergent', 'Sergent-Chef', 'Adjudant', 'Adjudant-Chef']) && $conditionsBase && $militaire->a_permis_conduire) {
                $this->creerAlerteFormation($militaire, 'CIA', "Certificat Interarmes (CIA)", $dateProposition, null, $enLot, $buffer, $now);
            }
        }

        // 6. BA1
        if (!in_array('BA1', $certificatsObtenus)) {
            if (in_array($grade, ['Sergent-Chef', 'Adjudant', 'Adjudant-Chef']) && in_array('CIA', $certificatsObtenus) && $conditionsBase && $anciennete >= 8) {
                $certifCIA = $militaire->relationLoaded('certificats')
                    ? $militaire->certificats->where('niveau_certificat', 'CIA')->first()
                    : $militaire->certificats()->where('niveau_certificat', 'CIA')->first();
                $dateConditions = null;
                if ($certifCIA && $certifCIA->pivot->date_obtention) {
                    $dateConditions = Carbon::parse($certifCIA->pivot->date_obtention)->addYears(3);
                }
                $this->creerAlerteFormation($militaire, 'BA1', "Brevet d'Arme N1", $dateProposition, $dateConditions, $enLot, $buffer, $now);
            }
        }

        // 7. BA2
        if (!in_array('BA2', $certificatsObtenus)) {
            if (in_array($grade, ['Adjudant', 'Adjudant-Chef']) && in_array('BA1', $certificatsObtenus) && $conditionsBase) {
                $certifBA1 = $militaire->relationLoaded('certificats')
                    ? $militaire->certificats->where('niveau_certificat', 'BA1')->first()
                    : $militaire->certificats()->where('niveau_certificat', 'BA1')->first();
                $dateConditions = null;
                if ($certifBA1 && $certifBA1->pivot->date_obtention) {
                    $dateConditions = Carbon::parse($certifBA1->pivot->date_obtention)->addYears(3);
                }
                $this->creerAlerteFormation($militaire, 'BA2', "Brevet d'Arme N2", $dateProposition, $dateConditions, $enLot, $buffer, $now);
            }
        }

        // 8. CEM
        if (!in_array('CEM', $certificatsObtenus)) {
            if (in_array($grade, ['Capitaine', 'Commandant'])) {
                if (($grade === 'Capitaine' && $ancienneteGrade >= 3) || $grade === 'Commandant') {
                    if ($age <= 45) {
                        $this->creerAlerteFormation($militaire, 'CEM', "Cour d'État-Major", $dateProposition, null, $enLot, $buffer, $now);
                    }
                }
            }
        }

        // 9. CERT_EM
        if (!in_array('CERT_EM', $certificatsObtenus)) {
            if ($grade == 'Commandant' && $age > 45) {
                $this->creerAlerteFormation($militaire, 'CERT_EM', "Certificat d'État-Major", $dateProposition, null, $enLot, $buffer, $now);
            }
        }

        // 10. ECOLE_GUERRE
        if (!in_array('ECOLE_GUERRE', $certificatsObtenus)) {
            if (in_array($grade, ['Lieutenant-colonel', 'Colonel', 'Colonel-Major']) && $ancienneteGrade >= 2 && $age <= 53) {
                $this->creerAlerteFormation($militaire, 'ECOLE_GUERRE', "École de Guerre", $dateProposition, null, $enLot, $buffer, $now);
            }
        }
    }

    private function creerAlertePromotion(Militaire $militaire, string $gradeCible, $dateProposition, $dateAnciennete, bool $enLot = false, ?array &$buffer = null, $now = null): void
    {
        $anneeProposition = $dateProposition->format('Y');
        $detailAnciennete = $dateAnciennete
            ? 'ancienneté atteinte le ' . $dateAnciennete->format('d/m/Y')
            : 'conditions remplies';
        $message = "Proposable pour {$anneeProposition} ({$detailAnciennete}) - Promotion à {$gradeCible}";
        $this->creerAlerte($militaire, 'promotion', $message, $dateProposition, $enLot, $buffer, $now);
    }

    private function creerAlerteFormation(Militaire $militaire, string $formation, string $nomFormation, $dateProposition, $dateConditions, bool $enLot = false, ?array &$buffer = null, $now = null): void
    {
        $anneeProposition = $dateProposition->format('Y');
        $detailConditions = $dateConditions
            ? 'conditions remplies le ' . $dateConditions->format('d/m/Y')
            : 'conditions remplies';
        $message = "Proposable pour {$anneeProposition} ({$detailConditions}) - Formation {$nomFormation}";
        $this->creerAlerte($militaire, 'formation', $message, $dateProposition, $enLot, $buffer, $now);
    }

    private function verifierRetraite(Militaire $militaire, bool $enLot = false, ?array &$buffer = null, $now = null): void
    {
        if (!$enLot) {
            Alerte::where('militaire_id', $militaire->id)
                ->where('type_alerte', 'retraite')
                ->where('est_vue', false)
                ->delete();
        }

        $dateRetraite = $militaire->calculerDateRetraite();

        if ($dateRetraite) {
            $diffJours = Carbon::now()->startOfDay()->diffInDays($dateRetraite);
            $moisRestants = floor($diffJours / 30);

            if ($moisRestants <= 12 && $diffJours >= 0) {
                $message = "Retraite dans {$moisRestants} mois (le " . $dateRetraite->format('d/m/Y') . ")";
                $this->creerAlerte($militaire, 'retraite', $message, $dateRetraite, $enLot, $buffer, $now);
            }
        }
    }

    private function creerAlerte(Militaire $militaire, string $type, string $message, $dateEcheance = null, bool $enLot = false, ?array &$buffer = null, $now = null): void
    {
        $echeance = $dateEcheance ?? Carbon::now()->addDays(2);

        if ($buffer !== null) {
            $dedupKey = "{$militaire->id}|{$type}|{$message}";
            if (!isset($buffer[$dedupKey])) {
                $buffer[$dedupKey] = [
                    'militaire_id'  => $militaire->id,
                    'type_alerte'   => $type,
                    'message'       => $message,
                    'date_echeance' => $echeance,
                    'est_vue'       => false,
                    'created_at'    => $now ?? now(),
                    'updated_at'    => $now ?? now(),
                ];
            }
            return;
        }

        $existantes = Alerte::where('militaire_id', $militaire->id)
            ->where('type_alerte', $type)
            ->where('message', $message)
            ->orderBy('id')
            ->get();

        if ($existantes->isNotEmpty()) {
            if ($existantes->count() > 1) {
                Alerte::whereIn('id', $existantes->slice(1)->pluck('id'))->delete();
            }
            return;
        }

        Alerte::create([
            'militaire_id'  => $militaire->id,
            'type_alerte'   => $type,
            'message'       => $message,
            'date_echeance' => $echeance,
            'est_vue'       => false,
        ]);
    }

    /**
     * Retourne la liste des IDs des militaires partant à la retraite pour une année cible.
     *
     * Les années N et N+1 (les seules affichées) sont calculées ensemble en un seul passage sur la table,
     * puis mises en cache : auparavant chaque année relisait toute la table en modèles Eloquent.
     */
    private function getIdsRetraitePourAnnee(int $anneeCible): array
    {
        $v = Militaire::getCacheVersion();
        $anneeCourante = (int) Carbon::now()->year;

        if ($anneeCible === $anneeCourante || $anneeCible === $anneeCourante + 1) {
            $tous = Cache::remember(
                "v{$v}:militaires:ids_retraite_paire_{$anneeCourante}",
                3600,
                fn () => $this->calculerIdsRetraite([$anneeCourante, $anneeCourante + 1])
            );

            return $tous[$anneeCible] ?? [];
        }

        return Cache::remember(
            "v{$v}:militaires:ids_retraite_{$anneeCible}",
            3600,
            fn () => $this->calculerIdsRetraite([$anneeCible])[$anneeCible] ?? []
        );
    }

    /**
     * @param  int[]  $annees
     * @return array<int, int[]>  IDs des militaires par année de départ à la retraite
     */
    private function calculerIdsRetraite(array $annees): array
    {
        $anneeCourante = (int) Carbon::now()->year;
        $resultat = array_fill_keys($annees, []);

        // Lignes brutes (ni modèles ni casts) : seules 4 colonnes sont nécessaires
        $lignes = DB::table('militaires')
            ->whereNull('deleted_at')
            ->whereNotNull('date_naissance')
            ->whereNotNull('grade_actuel')
            ->select('id', 'date_naissance', 'grade_actuel', 'statut')
            ->get();

        $ageParGrade = []; // un même grade revient des centaines de fois : résolu une seule fois

        foreach ($lignes as $m) {
            $grade = (string) $m->grade_actuel;
            if (!array_key_exists($grade, $ageParGrade)) {
                $ageParGrade[$grade] = Grade::getRetraiteForGrade($grade);
            }
            $ageRetraite = $ageParGrade[$grade];
            if (!$ageRetraite) {
                continue;
            }

            $rawDate = (string) $m->date_naissance;
            $anneeNaissance = preg_match('/^\d{4}/', $rawDate)
                ? (int) substr($rawDate, 0, 4)
                : (int) Carbon::parse($rawDate)->year;
            if ($anneeNaissance <= 0) {
                continue;
            }
            $anneeRetraite = $anneeNaissance + (int) $ageRetraite;
            $statutNorm = mb_strtolower(trim((string) $m->statut));
            $estActif = in_array($statutNorm, Militaire::STATUTS_ACTIFS, true);
            // Comme Gendarme : les procédures en cours et déserteurs restent dans les retraitables (suivi du sort)
            $estSuiviRetraite = $estActif || in_array($statutNorm, ['déserteur', 'deserteur', 'procédure en cours', 'procedure en cours'], true);

            foreach ($annees as $anneeCible) {
                if ($anneeCible === $anneeCourante) {
                    if ($anneeRetraite === $anneeCible || ($estSuiviRetraite && $anneeRetraite < $anneeCible)) {
                        $resultat[$anneeCible][] = (int) $m->id;
                    }
                } elseif ($estSuiviRetraite && $anneeRetraite === $anneeCible) {
                    $resultat[$anneeCible][] = (int) $m->id;
                }
            }
        }

        return $resultat;
    }

    /**
     * Calcule les statistiques des cartes en tenant compte des filtres actifs (recherche, grade et statut).
     */
    private function computeIndexStats(?string $search, mixed $gradeVal, ?string $statutFilter, array $idsN, array $idsN1): array
    {
        $statutNorm = $statutFilter !== null ? mb_strtolower(trim($statutFilter)) : 'all';
        $filterByStatut = !in_array($statutNorm, ['', 'all', 'actif', 'retraites_n', 'retraites_n1'], true);

        $hasDynamicFilters = ($search !== null && trim($search) !== '')
            || ($gradeVal !== null && $gradeVal !== '' && $gradeVal !== 'null')
            || $filterByStatut;

        $buildStats = function () use ($search, $gradeVal, $statutFilter, $filterByStatut, $idsN, $idsN1) {
            $baseQuery = Militaire::query()
                ->search($search)
                ->filterGrade($gradeVal);

            if ($filterByStatut) {
                $baseQuery->filterStatut($statutFilter, $idsN, $idsN1);
            }

            $actifsSqlList = implode(', ', array_map(fn ($s) => "'" . str_replace("'", "''", $s) . "'", Militaire::STATUTS_ACTIFS));
            $stNorm = "TRIM(LOWER(COALESCE(militaires.statut, '')))";
            $posNorm = "TRIM(LOWER(COALESCE(militaires.position_actuelle, '')))";
            $isActifExpr = "({$stNorm} IN ({$actifsSqlList}))";
            $isPropresExpr = "({$isActifExpr} AND {$stNorm} NOT IN ('détaché', 'detache', 'stage', 'en stage', 'formation', 'déserteur', 'deserteur', 'procédure en cours', 'procedure en cours') AND {$posNorm} NOT IN ('en détachement', 'en detachement', 'détaché', 'detache', 'en stage', 'stage', 'en formation', 'formation', 'en désertion', 'en desertion', 'procédure en cours', 'procedure en cours'))";
            $isDetacheExpr = "({$isActifExpr} AND ({$stNorm} IN ('détaché', 'detache') OR {$posNorm} IN ('en détachement', 'en detachement', 'détaché', 'detache')))";
            $isStageExpr = "({$isActifExpr} AND ({$stNorm} IN ('stage', 'en stage') OR {$posNorm} IN ('stage', 'en stage')))";
            $isFormationExpr = "({$isActifExpr} AND ({$stNorm} = 'formation' OR {$posNorm} IN ('formation', 'en formation')))";

            $idsNClean = array_values(array_filter(array_map('intval', $idsN), fn ($id) => $id > 0));
            $idsN1Clean = array_values(array_filter(array_map('intval', $idsN1), fn ($id) => $id > 0));
            $retNExpr = empty($idsNClean) ? '0' : 'CASE WHEN militaires.id IN (' . implode(',', $idsNClean) . ') THEN 1 ELSE 0 END';
            $retN1Expr = empty($idsN1Clean) ? '0' : 'CASE WHEN militaires.id IN (' . implode(',', $idsN1Clean) . ') THEN 1 ELSE 0 END';

            $row = $baseQuery->selectRaw("
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN {$isActifExpr} THEN 1 ELSE 0 END), 0) AS actifs,
                COALESCE(SUM(CASE WHEN {$isPropresExpr} THEN 1 ELSE 0 END), 0) AS propres_dttia,
                COALESCE(SUM(CASE WHEN {$isDetacheExpr} THEN 1 ELSE 0 END), 0) AS detaches,
                COALESCE(SUM(CASE WHEN {$isStageExpr} THEN 1 ELSE 0 END), 0) AS stages,
                COALESCE(SUM(CASE WHEN {$isFormationExpr} THEN 1 ELSE 0 END), 0) AS formations,
                COALESCE(SUM({$retNExpr}), 0) AS retraites_n,
                COALESCE(SUM({$retN1Expr}), 0) AS retraites_n1
            ")->first();

            return [
                'total'         => (int) ($row->total ?? 0),
                'actifs'        => (int) ($row->actifs ?? 0),
                'propres_dttia' => (int) ($row->propres_dttia ?? 0),
                'detaches'      => (int) ($row->detaches ?? 0),
                'stages'        => (int) ($row->stages ?? 0),
                'formations'    => (int) ($row->formations ?? 0),
                'retraites_n'   => (int) ($row->retraites_n ?? 0),
                'retraites_n1'  => (int) ($row->retraites_n1 ?? 0),
            ];
        };

        if (!$hasDynamicFilters) {
            $v = Militaire::getCacheVersion();
            return Cache::remember("v{$v}:militaires:stats_summary", 600, $buildStats);
        }

        return $buildStats();
    }
}
