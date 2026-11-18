<?php

namespace App\Http\Controllers;

use App\Models\Alerte;
use App\Models\Contrat;
use App\Models\Militaire;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class AlerteController extends Controller
{
    /**
     * Afficher la liste des alertes.
     */
    public function index(Request $request)
    {
        $query = Alerte::with('militaire')->where('type_alerte', '!=', 'mutation');

        // Filtre par type
        if ($request->filled('type')) {
            $query->where('type_alerte', $request->type);
        }

        // Filtre par statut (vue/non vue)
        if ($request->filled('statut')) {
            if ($request->statut === 'vue') {
                $query->where('est_vue', true);
            } elseif ($request->statut === 'non_vue') {
                $query->where('est_vue', false);
            }
        }

        // Recherche multi-colonnes améliorée
        if ($request->filled('search')) {
            $search = trim($request->search);
            
            // Conversion éventuelle de format de date JJ/MM/AAAA en AAAA-MM-JJ
            $dateConverted = null;
            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $search, $matches)) {
                $dateConverted = sprintf('%04d-%02d-%02d', $matches[3], $matches[2], $matches[1]);
            }

            $query->where(function($q) use ($search, $dateConverted) {
                // 1. Recherche par Militaire (nom, prénom, matricule)
                $q->whereHas('militaire', function($mQ) use ($search) {
                    $mQ->where('nom', 'like', "%{$search}%")
                       ->orWhere('prenom', 'like', "%{$search}%")
                       ->orWhere('matricule', 'like', "%{$search}%");
                })
                // 2. Recherche par Type d'alerte (promotion, formation, contrat, retraite)
                ->orWhere('type_alerte', 'like', "%{$search}%")
                // 3. Recherche par Message / Description
                ->orWhere('message', 'like', "%{$search}%");

                if ($dateConverted) {
                    $q->orWhere('date_echeance', $dateConverted);
                }
            });
        }

        $alertes = $query->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString()
            ->through(fn ($alerte) => [
                'id' => $alerte->id,
                'type_alerte' => $alerte->type_alerte,
                'message' => $alerte->message,
                'date_echeance' => $alerte->date_echeance?->format('Y-m-d'),
                'date_echeance_formatted' => $alerte->date_echeance?->format('d/m/Y'),
                'est_vue' => $alerte->est_vue,
                'created_at' => $alerte->created_at?->format('d/m/Y H:i'),
                'militaire' => $alerte->militaire ? [
                    'id' => $alerte->militaire->id,
                    'nom' => $alerte->militaire->nom,
                    'prenom' => $alerte->militaire->prenom,
                    'matricule' => $alerte->militaire->matricule,
                    'grade_actuel' => $alerte->militaire->grade_actuel,
                ] : null,
            ]);

        // Statistiques globales calculées en direct pour garantir des chiffres 100% dynamiques et synchronisés
        $countsByType = Alerte::where('type_alerte', '!=', 'mutation')->selectRaw('type_alerte, count(*) as count')->groupBy('type_alerte')->pluck('count', 'type_alerte');
        $statistiques = [
            'total' => Alerte::where('type_alerte', '!=', 'mutation')->count(),
            'non_vues' => Alerte::where('type_alerte', '!=', 'mutation')->where('est_vue', false)->count(),
            'vues' => Alerte::where('type_alerte', '!=', 'mutation')->where('est_vue', true)->count(),
            'promotions' => (int) ($countsByType['promotion'] ?? 0),
            'formations' => (int) ($countsByType['formation'] ?? 0),
            'retraites' => (int) ($countsByType['retraite'] ?? 0),
            'contrats' => (int) ($countsByType['contrat'] ?? 0),
        ];

        return Inertia::render('alertes/index', [
            'alertes' => $alertes,
            'statistiques' => $statistiques,
            'filters' => $request->only(['search', 'type', 'statut']),
        ]);
    }

    /**
     * Marquer une alerte comme vue (archivée)
     */
    public function marquerVue(Alerte $alerte)
    {
        $alerte->update(['est_vue' => true]);

        Cache::forget('alertes:non_vues_count');
        Cache::forget('alertes:non_vues_count_gendarme');
        Cache::forget('dashboard:statistiques_cards');
        Cache::forget('alertes:statistiques_globales');

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('success', 'Alerte marquée comme vue avec succès.');
    }

    /**
     * Marquer toutes les alertes non vues comme vues
     */
    public function marquerToutVue()
    {
        $alertes = Alerte::where('est_vue', false);
        $count = $alertes->count();

        if ($count > 0) {
            $alertes->update(['est_vue' => true]);
            $message = "{$count} alerte(s) ont été marquées comme vues avec succès.";
        } else {
            $message = "Aucune alerte à marquer comme vue.";
        }

        Cache::forget('alertes:non_vues_count');
        Cache::forget('alertes:non_vues_count_gendarme');
        Cache::forget('dashboard:statistiques_cards');
        Cache::forget('alertes:statistiques_globales');

        return redirect()->back()->with('success', $message);
    }

    /**
     * Supprimer les alertes de mutations (réservées à la Gendarmerie)
     */
    public function checkMutations()
    {
        Alerte::where('type_alerte', 'mutation')->delete();
        return redirect()->back()->with('info', "Les alertes de mutation sont réservées à la Gendarmerie.");
    }

    /**
     * GRADES ÉLIGIBLES POUR LES ALERTES DE CONTRAT
     * Sous-officiers jusqu'à 1ère classe uniquement
     */
    private function getGradesEligiblesContrat(): array
    {
        return [
            'Soldat 2',
            'Soldat 1',
            'Caporal',
            'Caporal-chef',
            'Sergent',
            'Sergent-Chef',
            'Adjudant',
            'Adjudant-Chef',
            'Major'
        ];
    }

    /**
     * Vérifier et créer les alertes pour les renouvellements de contrat
     */
    public function checkRenouvellements()
    {
        $gradesEligibles = $this->getGradesEligiblesContrat();

        $militaires = Militaire::whereIn('grade_actuel', $gradesEligibles)->get();

        $createdCount = 0;
        $alreadyExists = 0;
        $moins5ans = 0;
        $sansDateEntree = 0;

        foreach ($militaires as $militaire) {
            if (!$militaire->date_entree_service) {
                $sansDateEntree++;
                continue;
            }

            $serviceYears = floor($militaire->date_entree_service->diffInYears(now()));

            if ($serviceYears < 5) {
                $moins5ans++;
                Alerte::where('militaire_id', $militaire->id)
                    ->where('type_alerte', 'contrat')
                    ->delete();
                continue;
            }

            $alerteExiste = Alerte::where('militaire_id', $militaire->id)
                ->where('type_alerte', 'contrat')
                ->exists();

            if ($alerteExiste) {
                $alreadyExists++;
            } else {
                Alerte::create([
                    'militaire_id' => $militaire->id,
                    'type_alerte' => 'contrat',
                    'message' => "Renouvellement de contrat requis pour {$militaire->prenom} {$militaire->nom} ({$serviceYears} ans de service) - Grade: {$militaire->grade_actuel}",
                    'date_echeance' => now()->addMonths(6),
                    'est_vue' => false,
                ]);
                $createdCount++;
            }
        }

        if ($createdCount > 0) {
            $message = "✅ {$createdCount} nouvelle(s) alerte(s) de contrat créée(s) avec succès !";
        } elseif ($alreadyExists > 0) {
            $message = "ℹ️ Tous les militaires éligibles ({$alreadyExists}) ont déjà une alerte de contrat.";
        } else {
            $message = "ℹ️ Aucun militaire éligible trouvé (grade éligible + 5 ans de service).";
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Vérifier les alertes pour un militaire spécifique
     */
    public function verifierAlertesMilitaire(int $militaireId): bool
    {
        $militaire = Militaire::find($militaireId);

        if (!$militaire) {
            return false;
        }

        $gradesEligibles = $this->getGradesEligiblesContrat();

        Alerte::where('militaire_id', $militaire->id)
            ->where('type_alerte', 'contrat')
            ->delete();

        if (!in_array($militaire->grade_actuel, $gradesEligibles)) {
            return false;
        }

        if (!$militaire->date_entree_service) {
            return false;
        }

        $serviceYears = floor($militaire->date_entree_service->diffInYears(now()));

        if ($serviceYears < 5) {
            return false;
        }

        Alerte::create([
            'militaire_id' => $militaire->id,
            'type_alerte' => 'contrat',
            'message' => "Renouvellement de contrat requis pour {$militaire->prenom} {$militaire->nom} ({$serviceYears} ans de service) - Grade: {$militaire->grade_actuel}",
            'date_echeance' => now()->addMonths(6),
            'est_vue' => false,
        ]);

        return true;
    }

    /**
     * Générer toutes les alertes automatiquement (Promotions, Formations, Contrats, Retraites)
     */
    public function genererAlertes()
    {
        // 1. Basculer automatiquement en 'retraité' les militaires ayant dépassé la limite d'âge de leur grade
        $this->actualiserStatutRetraites();

        // 2. Vider et réinitialiser la table des alertes pour générer à neuf et ultra-rapidement
        Alerte::query()->delete();

        // 3. Générer l'ensemble de toutes les alertes via le vérificateur complet (Promotions, Formations, Retraites, Contrats)
        // en préchargeant certificats et contrats pour éliminer les requêtes N+1 et insérer par paquets ultra-rapides
        $militaireController = app(MilitaireController::class);
        $buffer = [];
        $now = now();

        Militaire::enActivite()
            ->with(['certificats', 'contratActif', 'contrats'])
            ->chunkById(500, function ($militaires) use ($militaireController, &$buffer, $now) {
                foreach ($militaires as $militaire) {
                    $militaireController->verifierAlertes($militaire, true, $buffer, $now);
                }
                if (!empty($buffer)) {
                    foreach (array_chunk($buffer, 500) as $chunk) {
                        Alerte::insert($chunk);
                    }
                    $buffer = [];
                }
            });

        if (!empty($buffer)) {
            foreach (array_chunk($buffer, 500) as $chunk) {
                Alerte::insert($chunk);
            }
            $buffer = [];
        }

        // Purger les alertes de mutations éventuelles (réservées à la Gendarmerie)
        Alerte::where('type_alerte', 'mutation')->delete();

        // 3. Purger les caches statistiques et compteurs
        Cache::forget('alertes:non_vues_count');
        Cache::forget('alertes:non_vues_count_gendarme');
        Cache::forget('dashboard:statistiques_cards');
        Cache::forget('alertes:statistiques_globales');
        Militaire::incrementCacheVersion();
        \App\Http\Controllers\CarteController::flush();

        $totalNonVues = Alerte::where('type_alerte', '!=', 'mutation')->where('est_vue', false)->count();

        return redirect()->back()->with('success', "Toutes les alertes (Promotions, Formations, Contrats, Retraites) ont été générées et synchronisées avec succès ! ({$totalNonVues} alertes actives)");
    }

    /**
     * Bascule automatiquement en 'retraité' les militaires ayant dépassé la limite d'âge
     */
    private function actualiserStatutRetraites(): int
    {
        $militaires = Militaire::where('statut', 'actif')
            ->select('id', 'date_naissance', 'grade_actuel', 'statut')
            ->get();

        $retraitesIds = [];
        foreach ($militaires as $m) {
            if ($m->estRetraiteDepassee()) {
                $retraitesIds[] = $m->id;
            }
        }

        if (!empty($retraitesIds)) {
            Militaire::whereIn('id', $retraitesIds)->update(['statut' => 'retraité']);
            Militaire::incrementCacheVersion();
            \App\Http\Controllers\CarteController::flush();
        }

        return count($retraitesIds);
    }

    /**
     * Générer les alertes de promotion (requêtes de masse optimisées)
     */
    private function genererAlertesPromotion(): int
    {
        $militaires = Militaire::where('statut', 'actif')
            ->whereNull('date_deces')
            ->select('id', 'nom', 'prenom', 'grade_actuel', 'date_grade_actuel', 'date_derniere_promotion', 'date_entree_service')
            ->get();

        $existingAlertes = Alerte::where('type_alerte', 'promotion')
            ->where('est_vue', false)
            ->pluck('militaire_id')
            ->all();
        $existingMap = array_flip($existingAlertes);

        $toInsert = [];
        $now = now();
        $dateEcheance = $now->copy()->addMonths(6);

        foreach ($militaires as $militaire) {
            if (!isset($existingMap[$militaire->id]) && $militaire->aAncienneteGradeMin(3)) {
                $toInsert[] = [
                    'militaire_id' => $militaire->id,
                    'type_alerte' => 'promotion',
                    'message' => "{$militaire->prenom} {$militaire->nom} est éligible pour une promotion",
                    'date_echeance' => $dateEcheance,
                    'est_vue' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (!empty($toInsert)) {
            foreach (array_chunk($toInsert, 500) as $chunk) {
                Alerte::insert($chunk);
            }
        }

        return count($toInsert);
    }

    /**
     * Générer les alertes de retraite (requêtes de masse optimisées)
     */
    private function genererAlertesRetraite(): int
    {
        $militaires = Militaire::where('statut', 'actif')
            ->whereNull('date_deces')
            ->whereNotNull('date_naissance')
            ->select('id', 'nom', 'prenom', 'grade_actuel', 'date_naissance', 'statut')
            ->get();

        $existingAlertes = Alerte::where('type_alerte', 'retraite')
            ->where('est_vue', false)
            ->pluck('militaire_id')
            ->all();
        $existingMap = array_flip($existingAlertes);

        $toInsert = [];
        $now = now();

        foreach ($militaires as $militaire) {
            if (!isset($existingMap[$militaire->id]) && $militaire->estEligibleRetraite()) {
                $dateRetraite = $militaire->calculerDateRetraite();
                $toInsert[] = [
                    'militaire_id' => $militaire->id,
                    'type_alerte' => 'retraite',
                    'message' => "{$militaire->prenom} {$militaire->nom} est éligible à la retraite",
                    'date_echeance' => $dateRetraite,
                    'est_vue' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (!empty($toInsert)) {
            foreach (array_chunk($toInsert, 500) as $chunk) {
                Alerte::insert($chunk);
            }
        }

        return count($toInsert);
    }
}
