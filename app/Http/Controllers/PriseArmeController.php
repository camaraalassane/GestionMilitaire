<?php

namespace App\Http\Controllers;

use App\Exports\SituationPriseArmesExport;
use App\Models\Grade;
use App\Models\Militaire;
use App\Models\RegistreOperationnel;
use App\Services\SituationPriseArmeService;
use App\Support\SpaReferentiel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class PriseArmeController extends Controller
{
    public function index(Request $request, SituationPriseArmeService $spaService)
    {
        $annee = $request->filled('annee') && is_numeric($request->input('annee'))
            ? (int) $request->input('annee')
            : (int) now()->year;
        $regionFilter = $request->filled('region') ? (string) $request->input('region') : null;

        $donnees = $spaService->calculerDonneesSPA($annee, $regionFilter);
        $registres = $spaService->listerRegistres();

        $grades = Grade::orderByDesc('ordre')->get(['id', 'nom_grade', 'code_grade', 'ordre']);

        $anneesDisponibles = range(max(2023, $annee - 3), max((int) now()->year + 1, $annee));

        return Inertia::render('PriseArmes/Index', [
            'annee' => $annee,
            'regionFilter' => $donnees['region_filter'] ?? null,
            'anneesDisponibles' => $anneesDisponibles,
            'stats' => $donnees['stats'],
            'tableauA' => $donnees['tableauA'],
            'tableauxB' => $donnees['tableauxB'],
            'feminin' => $donnees['feminin'],
            'evolution' => $donnees['evolution'],
            'variation' => $donnees['variation'],
            'registres' => $registres,
            'referentiel' => [
                'regions' => SpaReferentiel::regions(),
                'tableauxUnites' => SpaReferentiel::tableauxUnites(),
                'toutesUnites' => SpaReferentiel::toutesUnites(),
                'gradesSpa' => SpaReferentiel::GRADES_SPA,
                'gradesMilitairesSpa' => SpaReferentiel::GRADES_MILITAIRES_SPA,
                'gradesLibelles' => SpaReferentiel::gradesLibelles(),
            ],
            'grades' => $grades,
        ]);
    }

    public function militairesDetails(Request $request, SituationPriseArmeService $spaService)
    {
        $validated = $request->validate([
            'grade_col' => 'nullable|string|max:20',
            'region' => 'nullable|string|max:100',
            'unite' => 'nullable|string|max:150',
            'sexe' => 'nullable|string|in:F,M,D,H',
            'mode' => 'nullable|string|in:spa,perte_mois,gain_mois',
            'annee' => 'nullable|integer',
            'mois' => 'nullable|integer|min:1|max:12',
        ]);

        $list = $spaService->listerMilitairesFiltres($validated);
        $totalH = count(array_filter($list, fn ($m) => ($m['sexe'] ?? 'M') === 'M'));
        $totalD = count(array_filter($list, fn ($m) => ($m['sexe'] ?? 'M') === 'F'));

        return response()->json([
            'total' => count($list),
            'total_h' => $totalH,
            'total_d' => $totalD,
            'militaires' => $list,
        ]);
    }

    public function lookupMilitaire(Request $request)
    {
        $search = trim((string) ($request->get('matricule') ?? $request->get('search') ?? ''));
        if (mb_strlen($search) < 2) {
            return response()->json([]);
        }

        $query = Militaire::query();
        foreach (preg_split('/\s+/u', mb_strtolower($search)) as $mot) {
            $like = '%' . $mot . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(matricule) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(nom) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(prenom) LIKE ?', [$like]);
            });
        }
        $results = $query
            ->limit(15)
            ->get([
                'id', 'matricule', 'nom', 'prenom', 'grade_actuel',
                'date_naissance', 'date_entree_service', 'unite', 'region',
            ])
            ->map(fn ($m) => [
                'id' => $m->id,
                'matricule' => $m->matricule,
                'nom' => $m->nom,
                'prenom' => $m->prenom,
                'grade' => $m->grade_actuel,
                'date_naissance' => $m->date_naissance?->format('Y-m-d'),
                'date_incorporation' => $m->date_entree_service?->format('Y-m-d'),
                'unite' => $m->unite,
                'region' => $m->region,
            ]);

        return response()->json($results);
    }

    public function storeRegistre(Request $request)
    {
        if (!Schema::hasTable('registres_operationnels')) {
            return redirect()->back()->with('error', 'Veuillez exécuter php artisan migrate pour activer la table des registres.');
        }

        $validated = $this->validateRegistre($request);
        $registre = RegistreOperationnel::create($validated);

        $this->synchroniserMilitaireSiApplicable($registre);

        return redirect()->back()->with('success', 'Entrée ajoutée au registre avec succès.');
    }

    public function updateRegistre(Request $request, RegistreOperationnel $registre)
    {
        $validated = $this->validateRegistre($request);
        DB::transaction(function () use ($registre, $validated) {
            // Annule d'abord l'effet de l'ancienne saisie, puis applique la nouvelle.
            $this->restaurerMilitaire($registre);
            $registre->fill($validated);
            if ($registre->isDirty('matricule')) {
                $registre->militaire_id = null;
            }
            $registre->save();
            $this->synchroniserMilitaireSiApplicable($registre);
        });

        return redirect()->back()->with('success', 'Entrée du registre mise à jour avec succès.');
    }

    public function destroyRegistre(RegistreOperationnel $registre)
    {
        DB::transaction(function () use ($registre) {
            $this->restaurerMilitaire($registre);
            $registre->delete();
        });

        return redirect()->back()->with('success', 'Entrée supprimée du registre.');
    }

    private function validateRegistre(Request $request): array
    {
        return $request->validate([
            'type_registre_code' => 'required|integer|between:1,5',
            'numero_ordre' => 'nullable|integer',
            'matricule' => 'nullable|string|max:50',
            'prenom' => 'nullable|string|max:150',
            'nom' => 'required|string|max:150',
            'grade' => 'nullable|string|max:100',
            'date_naissance' => 'nullable|date',
            'date_incorporation' => 'nullable|date',
            'corps_ou_arme' => 'nullable|string|max:150',
            'unite' => 'nullable|string|max:150',
            'region' => 'nullable|string|max:150',
            'operation' => 'nullable|string|max:255',
            'service_commande' => 'nullable|string|max:255',
            'date_engagement' => 'nullable|date',
            'date_evenement' => 'nullable|date',
            'date_avis_recherche' => 'nullable|date',
            'circonstances' => 'nullable|string',
            'lieu' => 'nullable|string|max:255',
            'avis_medecin' => 'nullable|string',
            'observations' => 'nullable|string',
        ]);
    }

    private const CHAMPS_ETAT = ['statut', 'position_actuelle', 'date_deces', 'circonstances_deces', 'motif_radiation'];

    private const TYPES_AVEC_STATUT = [
        RegistreOperationnel::TYPE_DISPARU,
        RegistreOperationnel::TYPE_DECEDE,
        RegistreOperationnel::TYPE_DESERTION,
        RegistreOperationnel::TYPE_CAPTIVITE,
    ];

    /**
     * Rend au militaire l'état qu'il avait avant cette entrée de registre.
     */
    private function restaurerMilitaire(RegistreOperationnel $registre): void
    {
        $etat = $registre->etat_precedent;
        if (!$etat || !$registre->militaire_id) {
            return;
        }

        $autre = RegistreOperationnel::where('militaire_id', $registre->militaire_id)
            ->whereKeyNot($registre->getKey())
            ->whereIn('type_registre_code', self::TYPES_AVEC_STATUT)
            ->latest('id')
            ->first();

        // On ne rétablit l'état d'origine que si l'état posé par cette entrée est toujours en vigueur :
        // si le militaire a été corrigé à la main depuis, cette correction est conservée.
        $militaire = Militaire::find($registre->militaire_id);
        if ($militaire && $this->etatPoseParEntree($militaire, (int) $registre->type_registre_code)) {
            Militaire::withoutRegistreSync(fn () => $militaire->forceFill($etat)->save());

            // Puis on réapplique l'autre entrée s'il y en a une.
            if ($autre) {
                if (!$autre->etat_precedent || $autre->id > $registre->id) {
                    $autre->etat_precedent = $etat;
                    $autre->saveQuietly();
                }
                $this->synchroniserMilitaireSiApplicable($autre);
            }
        }

        $registre->etat_precedent = null;
        $registre->saveQuietly();
    }

    /**
     * L'état actuel correspond-il bien à celui posé par une entrée de ce type ?
     */
    private function etatPoseParEntree(Militaire $militaire, int $type): bool
    {
        $statut = $militaire->statut;
        $position = mb_strtolower(trim((string) $militaire->position_actuelle));

        return match ($type) {
            RegistreOperationnel::TYPE_DECEDE => SituationPriseArmeService::estDecede($statut),
            RegistreOperationnel::TYPE_DESERTION => in_array(mb_strtolower(trim((string) $statut)), ['déserteur', 'deserteur'], true)
                || ((str_contains($position, 'désert') || str_contains($position, 'desert')) && !preg_match('/r[eéè]int[eéè]gr/iu', $position)),
            RegistreOperationnel::TYPE_DISPARU => in_array($position, ['porté disparu', 'porte disparu'], true),
            RegistreOperationnel::TYPE_CAPTIVITE => str_contains($position, 'otage'),
            default => false,
        };
    }

    private function synchroniserMilitaireSiApplicable(RegistreOperationnel $registre): void
    {
        if (!$registre->militaire_id && empty($registre->matricule)) {
            return;
        }

        $militaire = $registre->militaire_id
            ? Militaire::find($registre->militaire_id)
            : Militaire::where('matricule', trim($registre->matricule))->first();

        if (!$militaire) {
            return;
        }

        if ($registre->militaire_id !== $militaire->id) {
            $registre->militaire_id = $militaire->id;
            $registre->saveQuietly();
        }

        if (!$registre->etat_precedent && in_array($registre->type_registre_code, self::TYPES_AVEC_STATUT, true)) {
            $registre->etat_precedent = collect(self::CHAMPS_ETAT)
                ->mapWithKeys(fn ($champ) => [$champ => $militaire->getRawOriginal($champ)])
                ->all();
            $registre->saveQuietly();
        }

        Militaire::withoutRegistreSync(function () use ($registre, $militaire) {
            if ($registre->type_registre_code === RegistreOperationnel::TYPE_DECEDE) {
                $militaire->statut = 'décédé';
                if ($registre->date_evenement) {
                    $militaire->date_deces = $registre->date_evenement;
                }
                if ($registre->circonstances) {
                    $militaire->circonstances_deces = $registre->circonstances;
                }
                $militaire->save();
            } elseif ($registre->type_registre_code === RegistreOperationnel::TYPE_DESERTION) {
                $militaire->statut = 'déserteur';
                if ($registre->observations || $registre->circonstances) {
                    $militaire->motif_radiation = $registre->circonstances ?: $registre->observations;
                }
                $militaire->save();
            } elseif ($registre->type_registre_code === RegistreOperationnel::TYPE_DISPARU) {
                $militaire->position_actuelle = 'Porté disparu';
                $militaire->save();
            } elseif ($registre->type_registre_code === RegistreOperationnel::TYPE_CAPTIVITE) {
                $militaire->position_actuelle = 'Otage';
                $militaire->save();
            }
        });
    }

    public function export(Request $request)
    {
        $tab = $request->query('tab', 'global');
        $annee = $request->filled('annee') && is_numeric($request->query('annee'))
            ? (int) $request->query('annee')
            : (int) now()->year;

        $prefix = $tab === 'global'
            ? "SPA_COMPLETE_{$annee}"
            : 'SPA_' . strtoupper($tab) . "_{$annee}";

        $filename = sprintf('%s_%s.xlsx', $prefix, now()->format('Ymd_His'));

        $tmpPath = (new SituationPriseArmesExport($tab, $annee))->toTemporaryXlsx();

        return response()->download($tmpPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
