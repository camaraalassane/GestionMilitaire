<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\Militaire;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class GradeController extends Controller
{
    /**
     * Afficher la liste des grades.
     */
    public function index(Request $request)
    {
        $query = Grade::query();

        if ($request->filled('search')) {
            $this->applyCaseInsensitiveSearch($query, (string) $request->search, ['nom_grade', 'code_grade', 'type_grade']);
        }

        // Filtre par type
        if ($request->filled('type')) {
            $query->where('type_grade', $request->type);
        }

        $grades = $query->withCount([
                'militaires as effectif_total',
                'militaires as effectif_actif' => fn ($q) => $q->enActivite(),
            ])
            ->orderBy('ordre', 'desc')
            ->paginate(20)
            ->withQueryString()
            ->through(fn ($grade) => [
                'id' => $grade->id,
                'code_grade' => $grade->code_grade,
                'nom_grade' => $grade->nom_grade,
                'type_grade' => $grade->type_grade,
                'ordre' => $grade->ordre,
                'retraite_obligatoire' => $grade->retraite_obligatoire,
                'description' => $grade->description,
                'effectif_actif' => $grade->effectif_actif,
                'effectif_total' => $grade->effectif_total,
            ]);

        // Statistiques globales
        $statistiques = [
            'total_grades' => Grade::count(),
            'types_grades' => Grade::distinct('type_grade')->count('type_grade'),
            'total_militaires' => \App\Models\Militaire::enActivite()->count(),
        ];

        // Options pour les filtres
        $typesGrades = Grade::distinct('type_grade')
            ->pluck('type_grade')
            ->map(fn ($type) => ['label' => $type, 'value' => $type])
            ->toArray();

        return Inertia::render('grades/index', [
            'grades' => $grades,
            'statistiques' => $statistiques,
            'filters' => $request->only(['search', 'type']),
            'typesGrades' => $typesGrades,
        ]);
    }

    /**
     * Afficher les détails d'un grade.
     */
    public function show(Request $request, Grade $grade)
    {
        // Récupérer les militaires ayant ce grade avec recherche insensible à la casse
        $militairesQuery = $grade->militaires()->enActivite();

        if ($request->filled('search')) {
            $this->applyCaseInsensitiveSearch($militairesQuery, (string) $request->search, ['nom', 'prenom', 'matricule']);
        }
        
        $militaires = $militairesQuery
            ->orderBy('nom')
            ->orderBy('prenom')
            ->paginate(10)
            ->withQueryString()
            ->through(fn ($militaire) => [
                'id' => $militaire->id,
                'uuid' => $militaire->uuid,
                'matricule' => $militaire->matricule,
                'nom' => $militaire->nom,
                'prenom' => $militaire->prenom,
                'date_entree_service' => $militaire->date_entree_service?->format('d/m/Y'),
                'date_retraite' => $militaire->calculerDateRetraite()?->format('d/m/Y'),
                'specialite' => $militaire->specialite,
                'age' => $militaire->age,
                'anciennete' => $militaire->anciennete,
            ]);

        // Statistiques du grade
        $effectif_total = $grade->militaires()->count();
        $effectif_actif = $grade->militaires()->enActivite()->count();
        $effectif_retraite = $grade->militaires()->where('statut', 'retraité')->count();

        return Inertia::render('grades/show', [
            'grade' => [
                'id' => $grade->id,
                'code_grade' => $grade->code_grade,
                'nom_grade' => $grade->nom_grade,
                'type_grade' => $grade->type_grade,
                'ordre' => $grade->ordre,
                'retraite_obligatoire' => $grade->retraite_obligatoire,
                'description' => $grade->description,
            ],
            'militaires' => $militaires,
            'statistiques' => [
                'effectif_total' => $effectif_total,
                'effectif_actif' => $effectif_actif,
                'effectif_retraite' => $effectif_retraite,
            ],
        ]);
    }

    /**
     * Enregistrer un nouveau grade.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code_grade' => 'required|string|max:20|unique:grades,code_grade',
            'nom_grade'  => 'required|string|max:100',
            'type_grade' => 'required|string|max:50',
            'ordre'      => 'required|integer|min:0|unique:grades,ordre',
            'retraite_obligatoire' => 'nullable|integer|min:18|max:80',
            'description'=> 'nullable|string',
        ]);

        Grade::create($validated);

        return redirect()->route('grades.index')
                         ->with('success', 'Grade créé avec succès.');
    }

    /**
     * Mettre à jour un grade existant.
     */
    public function update(Request $request, Grade $grade)
    {
        $validated = $request->validate([
            'code_grade' => 'required|string|max:20|unique:grades,code_grade,' . $grade->id,
            'nom_grade'  => 'required|string|max:100',
            'type_grade' => 'required|string|max:50',
            'ordre'      => 'required|integer|min:0|unique:grades,ordre,' . $grade->id,
            'retraite_obligatoire' => 'nullable|integer|min:18|max:80',
            'description'=> 'nullable|string',
        ]);

        $ancienNom = $grade->nom_grade;

        DB::transaction(function () use ($grade, $validated, $ancienNom) {
            $grade->update($validated);

            // Maintenir la cohérence de grade_actuel sur les fiches liées si le libellé change
            if ($ancienNom !== $validated['nom_grade']) {
                DB::table('militaires')
                    ->where(function ($q) use ($grade, $ancienNom) {
                        $q->where('grade_id', $grade->id)
                          ->orWhereRaw('TRIM(LOWER(grade_actuel)) = ?', [mb_strtolower(trim($ancienNom))]);
                    })
                    ->update([
                        'grade_id' => $grade->id,
                        'grade_actuel' => $validated['nom_grade'],
                    ]);
                Militaire::incrementCacheVersion();
            }
        });

        return redirect()->route('grades.index')
                         ->with('success', 'Grade mis à jour avec succès.');
    }

    /**
     * Recherche multi-mots insensible à la casse (compatible PostgreSQL et SQLite).
     *
     * @param  string[]  $columns
     */
    private function applyCaseInsensitiveSearch($query, string $search, array $columns): void
    {
        $clean = preg_replace('/\s+/', ' ', trim($search));
        if ($clean === '') {
            return;
        }

        $terms = explode(' ', $clean);
        $query->where(function ($q) use ($terms, $columns) {
            foreach ($terms as $term) {
                $like = '%' . mb_strtolower($term) . '%';
                $q->where(function ($subQ) use ($columns, $like) {
                    foreach ($columns as $idx => $col) {
                        $method = $idx === 0 ? 'whereRaw' : 'orWhereRaw';
                        $subQ->$method("LOWER(COALESCE({$col}, '')) LIKE ?", [$like]);
                    }
                });
            }
        });
    }
}