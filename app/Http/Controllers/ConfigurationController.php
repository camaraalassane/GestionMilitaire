<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Militaire;
use App\Models\Position;
use App\Models\Region;
use App\Models\Unite;
use App\Support\SpaReferentiel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ConfigurationController extends Controller
{
    /**
     * Affiche la page de configuration (Régions DRTTIA, Unités & Structures, Positions).
     */
    public function index(Request $request)
    {
        $regionsRaw = Region::withCount('unites')
            ->orderBy('ordre')
            ->orderBy('code')
            ->get();

        // Comptage effectif réel des militaires par région normalisée (sans requêtes N+1)
        $militairesByRegion = [];
        $regRows = DB::table('militaires')
            ->whereNull('deleted_at')
            ->whereNotNull('region')
            ->where('region', '!=', '')
            ->selectRaw('region, COUNT(*) as total')
            ->groupBy('region')
            ->get();
        foreach ($regRows as $row) {
            $norm = SpaReferentiel::normalizeRegion($row->region) ?? trim((string) $row->region);
            $key = mb_strtolower($norm);
            $militairesByRegion[$key] = ($militairesByRegion[$key] ?? 0) + (int) $row->total;
        }

        // Comptage effectif réel des militaires par unité normalisée
        $militairesByUnite = [];
        $uniteRows = DB::table('militaires')
            ->whereNull('deleted_at')
            ->whereNotNull('unite')
            ->where('unite', '!=', '')
            ->selectRaw('LOWER(TRIM(unite)) as u_key, COUNT(*) as total')
            ->groupBy(DB::raw('LOWER(TRIM(unite))'))
            ->get();
        foreach ($uniteRows as $row) {
            $militairesByUnite[$row->u_key] = (int) $row->total;
        }

        $regions = $regionsRaw->map(function (Region $r) use ($militairesByRegion) {
            $count = ($militairesByRegion[mb_strtolower(trim($r->code))] ?? 0);
            return [
                'id' => $r->id,
                'code' => $r->code,
                'nom' => $r->nom,
                'description' => $r->description,
                'ordre' => $r->ordre,
                'unites_count' => $r->unites_count,
                'militaires_count' => $count,
            ];
        })->values();

        $unites = Unite::with('region:id,code,nom')
            ->orderBy('nom')
            ->get()
            ->map(function (Unite $u) use ($militairesByUnite) {
                return [
                    'id' => $u->id,
                    'region_id' => $u->region_id,
                    'region' => $u->region ? [
                        'id' => $u->region->id,
                        'code' => $u->region->code,
                        'nom' => $u->region->nom,
                    ] : null,
                    'nom' => $u->nom,
                    'code' => $u->code,
                    'categorie' => $u->categorie,
                    'tableau_spa' => $u->tableau_spa,
                    'type' => $u->type,
                    'est_operationnelle' => (bool) $u->est_operationnelle,
                    'militaires_count' => $militairesByUnite[mb_strtolower(trim($u->nom))] ?? 0,
                ];
            })->values();

        $positions = Position::orderBy('nom')
            ->get()
            ->map(fn (Position $p) => [
                'id' => $p->id,
                'nom' => $p->nom,
                'code' => $p->code,
                'type' => $p->type,
                'description' => $p->description,
                'est_active' => (bool) $p->est_active,
            ])->values();

        $stats = [
            'total_regions' => $regions->count(),
            'total_unites' => $unites->count(),
            'unites_propres_dttia' => $unites->where('categorie', 'propre_dttia')->count(),
            'unites_detachement' => $unites->where('categorie', 'detachement')->count(),
            'unites_stages_formations' => $unites->whereIn('categorie', ['stage', 'formation'])->count(),
            'total_positions' => $positions->count(),
        ];

        return Inertia::render('Configurations/Index', [
            'regions' => $regions,
            'unites' => $unites,
            'positions' => $positions,
            'stats' => $stats,
        ]);
    }

    // ==========================================
    // RÉGIONS DRTTIA
    // ==========================================

    public function storeRegion(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:regions,code',
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'ordre' => 'nullable|integer|min:0',
        ], [
            'code.unique' => 'Ce code de région existe déjà.',
            'code.required' => 'Le code de la région est obligatoire.',
            'nom.required' => 'Le nom de la région est obligatoire.',
        ]);

        $regionCodeLower = mb_strtolower(trim($validated['code']));
        if (Region::whereRaw('LOWER(TRIM(code)) = ?', [$regionCodeLower])->exists()) {
            return redirect()->back()->withErrors(['code' => 'Ce code de région existe déjà.']);
        }

        $region = Region::create([
            'code' => trim($validated['code']),
            'nom' => trim($validated['nom']),
            'description' => !empty($validated['description']) ? trim($validated['description']) : null,
            'ordre' => (int) ($validated['ordre'] ?? 0),
        ]);

        $this->invalidateReferentielCache();
        $this->logAction('Création', "A créé la région {$region->code} ({$region->nom})");

        return redirect()->back()->with('success', 'Région enregistrée avec succès.');
    }

    public function updateRegion(Request $request, Region $region)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:regions,code,' . $region->id,
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'ordre' => 'nullable|integer|min:0',
            'propager_militaires' => 'nullable|boolean',
        ], [
            'code.unique' => 'Ce code de région est déjà utilisé.',
            'code.required' => 'Le code de la région est obligatoire.',
            'nom.required' => 'Le nom de la région est obligatoire.',
        ]);

        $oldCode = trim($region->code);
        $newCode = trim($validated['code']);

        if (Region::where('id', '!=', $region->id)->whereRaw('LOWER(TRIM(code)) = ?', [mb_strtolower($newCode)])->exists()) {
            return redirect()->back()->withErrors(['code' => 'Ce code de région est déjà utilisé.']);
        }

        DB::transaction(function () use ($region, $validated, $oldCode, $newCode, $request) {
            $region->update([
                'code' => $newCode,
                'nom' => trim($validated['nom']),
                'description' => !empty($validated['description']) ? trim($validated['description']) : null,
                'ordre' => (int) ($validated['ordre'] ?? 0),
            ]);

            if ($oldCode !== $newCode && $request->boolean('propager_militaires', true)) {
                $oldLower = mb_strtolower($oldCode);
                DB::table('militaires')
                    ->whereRaw('LOWER(TRIM(COALESCE(region, \'\'))) = ?', [$oldLower])
                    ->update(['region' => $newCode]);
                DB::table('affectations')
                    ->whereRaw('LOWER(TRIM(COALESCE(region, \'\'))) = ?', [$oldLower])
                    ->update(['region' => $newCode]);
            }
        });

        $this->invalidateReferentielCache();
        $this->logAction('Modification', "A modifié la région {$region->code} ({$region->nom})");

        return redirect()->back()->with('success', 'Région modifiée avec succès.');
    }

    public function destroyRegion(Region $region)
    {
        $unitesCount = $region->unites()->count();
        $militairesCount = DB::table('militaires')
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(TRIM(COALESCE(region, \'\'))) = ?', [mb_strtolower(trim($region->code))])
            ->count();

        if ($unitesCount > 0 || $militairesCount > 0) {
            return redirect()->back()->with(
                'error',
                "Impossible de supprimer la région « {$region->code} » car elle contient {$unitesCount} unité(s) et {$militairesCount} militaire(s)."
            );
        }

        $code = $region->code;
        $region->delete();
        $this->invalidateReferentielCache();
        $this->logAction('Suppression', "A supprimé la région {$code}");

        return redirect()->back()->with('success', 'Région supprimée avec succès.');
    }

    // ==========================================
    // UNITÉS & STRUCTURES
    // ==========================================

    public function storeUnite(Request $request)
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255|unique:unites,nom',
            'code' => 'nullable|string|max:50',
            'categorie' => 'required|string|in:propre_dttia,detachement,stage,formation',
            'region_id' => 'nullable|exists:regions,id',
            'tableau_spa' => 'nullable|string|in:B,B1,B2,B3',
            'type' => 'nullable|string|max:100',
            'est_operationnelle' => 'nullable|boolean',
        ], [
            'nom.unique' => 'Cette unité ou position existe déjà.',
            'nom.required' => 'Le nom de l\'unité ou structure est obligatoire.',
            'categorie.required' => 'La catégorie est obligatoire.',
        ]);

        $nomTrimmed = trim($validated['nom']);
        if (Unite::whereRaw('LOWER(TRIM(nom)) = ?', [mb_strtolower($nomTrimmed)])->exists()) {
            return redirect()->back()->withErrors(['nom' => 'Cette unité ou structure existe déjà.']);
        }

        if ($validated['categorie'] === 'propre_dttia' && empty($validated['region_id'])) {
            return redirect()->back()->withErrors(['region_id' => 'Veuillez sélectionner une région DRTTIA pour une unité propre à la DTTIA.']);
        }

        $regionId = in_array($validated['categorie'], ['detachement', 'stage'], true)
            ? null
            : ($validated['region_id'] ?? null);
        $tableauSpa = $validated['categorie'] === 'propre_dttia'
            ? null
            : (!empty($validated['tableau_spa']) ? $validated['tableau_spa'] : null);

        $unite = Unite::create([
            'region_id' => $regionId,
            'nom' => $nomTrimmed,
            'code' => !empty($validated['code']) ? trim($validated['code']) : null,
            'categorie' => $validated['categorie'],
            'tableau_spa' => $tableauSpa,
            'type' => !empty($validated['type']) ? trim($validated['type']) : null,
            'est_operationnelle' => $request->boolean('est_operationnelle', true),
        ]);

        $this->invalidateReferentielCache();
        $this->logAction('Création', "A ajouté l'unité/structure {$unite->nom} ({$unite->categorie})");

        return redirect()->back()->with('success', 'Unité / structure enregistrée avec succès.');
    }

    public function updateUnite(Request $request, Unite $unite)
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255|unique:unites,nom,' . $unite->id,
            'code' => 'nullable|string|max:50',
            'categorie' => 'required|string|in:propre_dttia,detachement,stage,formation',
            'region_id' => 'nullable|exists:regions,id',
            'tableau_spa' => 'nullable|string|in:B,B1,B2,B3',
            'type' => 'nullable|string|max:100',
            'est_operationnelle' => 'nullable|boolean',
            'propager_militaires' => 'nullable|boolean',
        ], [
            'nom.unique' => 'Ce nom d\'unité ou structure est déjà utilisé.',
            'nom.required' => 'Le nom de l\'unité ou structure est obligatoire.',
        ]);

        if ($validated['categorie'] === 'propre_dttia' && empty($validated['region_id'])) {
            return redirect()->back()->withErrors(['region_id' => 'Veuillez sélectionner une région DRTTIA pour une unité propre à la DTTIA.']);
        }

        $oldNom = trim($unite->nom);
        $newNom = trim($validated['nom']);

        if (Unite::where('id', '!=', $unite->id)->whereRaw('LOWER(TRIM(nom)) = ?', [mb_strtolower($newNom)])->exists()) {
            return redirect()->back()->withErrors(['nom' => 'Ce nom d\'unité ou structure est déjà utilisé.']);
        }

        $regionId = in_array($validated['categorie'], ['detachement', 'stage'], true)
            ? null
            : ($validated['region_id'] ?? null);
        $tableauSpa = $validated['categorie'] === 'propre_dttia'
            ? null
            : (!empty($validated['tableau_spa']) ? $validated['tableau_spa'] : null);

        DB::transaction(function () use ($unite, $validated, $oldNom, $newNom, $regionId, $tableauSpa, $request) {
            $unite->update([
                'region_id' => $regionId,
                'nom' => $newNom,
                'code' => !empty($validated['code']) ? trim($validated['code']) : null,
                'categorie' => $validated['categorie'],
                'tableau_spa' => $tableauSpa,
                'type' => !empty($validated['type']) ? trim($validated['type']) : null,
                'est_operationnelle' => $request->boolean('est_operationnelle', true),
            ]);

            if ($oldNom !== $newNom && $request->boolean('propager_militaires', true)) {
                $oldLower = mb_strtolower($oldNom);
                DB::table('militaires')
                    ->whereRaw('LOWER(TRIM(COALESCE(unite, \'\'))) = ?', [$oldLower])
                    ->update(['unite' => $newNom]);
                DB::table('affectations')
                    ->whereRaw('LOWER(TRIM(COALESCE(unite, \'\'))) = ?', [$oldLower])
                    ->update(['unite' => $newNom]);
            }
        });

        $this->invalidateReferentielCache();
        $this->logAction('Modification', "A modifié l'unité/structure {$unite->nom}");

        return redirect()->back()->with('success', 'Unité / structure modifiée avec succès.');
    }

    public function destroyUnite(Unite $unite)
    {
        $militairesCount = DB::table('militaires')
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(TRIM(COALESCE(unite, \'\'))) = ?', [mb_strtolower(trim($unite->nom))])
            ->count();

        if ($militairesCount > 0) {
            return redirect()->back()->with(
                'error',
                "Impossible de supprimer « {$unite->nom} » car {$militairesCount} militaire(s) y sont actuellement rattachés."
            );
        }

        $nom = $unite->nom;
        $unite->delete();
        $this->invalidateReferentielCache();
        $this->logAction('Suppression', "A supprimé l'unité/structure {$nom}");

        return redirect()->back()->with('success', 'Unité / structure supprimée avec succès.');
    }

    // ==========================================
    // POSITIONS
    // ==========================================

    public function storePosition(Request $request)
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255|unique:positions,nom',
            'code' => 'nullable|string|max:50',
            'type' => 'required|string|in:administrative,operationnelle',
            'description' => 'nullable|string',
            'est_active' => 'nullable|boolean',
        ], [
            'nom.unique' => 'Cette position existe déjà.',
            'nom.required' => 'Le libellé de la position est obligatoire.',
        ]);

        $nomTrimmed = trim($validated['nom']);
        if (Position::whereRaw('LOWER(TRIM(nom)) = ?', [mb_strtolower($nomTrimmed)])->exists()) {
            return redirect()->back()->withErrors(['nom' => 'Cette position existe déjà.']);
        }

        $position = Position::create([
            'nom' => $nomTrimmed,
            'code' => !empty($validated['code']) ? trim($validated['code']) : null,
            'type' => $validated['type'],
            'description' => !empty($validated['description']) ? trim($validated['description']) : null,
            'est_active' => $request->boolean('est_active', true),
        ]);

        $this->invalidateReferentielCache();
        $this->logAction('Création', "A ajouté la position {$position->nom}");

        return redirect()->back()->with('success', 'Position enregistrée avec succès.');
    }

    public function updatePosition(Request $request, Position $position)
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255|unique:positions,nom,' . $position->id,
            'code' => 'nullable|string|max:50',
            'type' => 'required|string|in:administrative,operationnelle',
            'description' => 'nullable|string',
            'est_active' => 'nullable|boolean',
            'propager_militaires' => 'nullable|boolean',
        ], [
            'nom.unique' => 'Ce libellé de position est déjà utilisé.',
            'nom.required' => 'Le libellé de la position est obligatoire.',
        ]);

        $oldNom = trim($position->nom);
        $newNom = trim($validated['nom']);

        if (Position::where('id', '!=', $position->id)->whereRaw('LOWER(TRIM(nom)) = ?', [mb_strtolower($newNom)])->exists()) {
            return redirect()->back()->withErrors(['nom' => 'Ce libellé de position est déjà utilisé.']);
        }

        DB::transaction(function () use ($position, $validated, $oldNom, $newNom, $request) {
            $position->update([
                'nom' => $newNom,
                'code' => !empty($validated['code']) ? trim($validated['code']) : null,
                'type' => $validated['type'],
                'description' => !empty($validated['description']) ? trim($validated['description']) : null,
                'est_active' => $request->boolean('est_active', true),
            ]);

            if ($oldNom !== $newNom && $request->boolean('propager_militaires', true)) {
                DB::table('militaires')
                    ->whereRaw('LOWER(TRIM(COALESCE(position_actuelle, \'\'))) = ?', [mb_strtolower($oldNom)])
                    ->update(['position_actuelle' => $newNom]);
            }
        });

        $this->invalidateReferentielCache();
        $this->logAction('Modification', "A modifié la position {$position->nom}");

        return redirect()->back()->with('success', 'Position modifiée avec succès.');
    }

    public function destroyPosition(Position $position)
    {
        $militairesCount = DB::table('militaires')
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(TRIM(COALESCE(position_actuelle, \'\'))) = ?', [mb_strtolower(trim($position->nom))])
            ->count();

        if ($militairesCount > 0) {
            return redirect()->back()->with(
                'error',
                "Impossible de supprimer la position « {$position->nom} » car {$militairesCount} fiche(s) l'utilisent actuellement."
            );
        }

        $nom = $position->nom;
        $position->delete();
        $this->invalidateReferentielCache();
        $this->logAction('Suppression', "A supprimé la position {$nom}");

        return redirect()->back()->with('success', 'Position supprimée avec succès.');
    }

    private function invalidateReferentielCache(): void
    {
        Militaire::incrementCacheVersion();
        SpaReferentiel::oublier();
    }

    private function logAction(string $action, string $description): void
    {
        if (auth()->check()) {
            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => $action,
                'description' => $description,
                'ip_address' => request()->ip(),
            ]);
        }
    }
}
