<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CertificatController;
use App\Http\Controllers\MilitaireController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\AlerteController;
use App\Http\Controllers\EligibiliteController;
use App\Http\Controllers\ContratController;
use App\Http\Controllers\AvancementController;
use App\Http\Controllers\CertificatDocumentController;
use App\Http\Controllers\MilitairesImportController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Rediriger la racine vers la page de login
Route::get('/', function () {
    return redirect()->route('login');
});

// Route du dashboard : Redirection intelligente selon le rôle
Route::get('/dashboard', function () {
    if (auth()->user()->isSuperAdmin()) {
        return redirect()->route('users.index');
    }
    if (!auth()->user()->isAdmin()) {
        auth()->logout();
        return redirect()->route('login')->with('error', 'Votre compte est en attente d\'activation par un administrateur.');
    }
    return app(DashboardController::class)->index();
})->middleware(['auth'])->name('dashboard');

// Routes réservées à l'Admin (Gestionnaire)
Route::middleware(['auth', 'admin'])->group(function () {
    // Dashboard actions
    Route::get('/dashboard/section', [DashboardController::class, 'section'])->name('dashboard.section');
    Route::get('/dashboard/export-proposables-annee-n', [DashboardController::class, 'exportProposablesAnneeN'])->name('dashboard.export-proposables-annee-n');
    Route::get('/dashboard/export-proposables-annee-n1', [DashboardController::class, 'exportProposablesAnneeN1'])->name('dashboard.export-proposables-annee-n1');
    Route::get('/dashboard/export-retraites-annee-n', [DashboardController::class, 'exportRetraitesAnneeN'])->name('dashboard.export-retraites-annee-n');
    Route::get('/dashboard/export-retraites-annee-n1', [DashboardController::class, 'exportRetraitesAnneeN1'])->name('dashboard.export-retraites-annee-n1');

    // Alertes
    Route::get('/alertes', [AlerteController::class, 'index'])->name('alertes.index');
    Route::post('/alertes/{alerte}/marquer-vue', [AlerteController::class, 'marquerVue'])->name('alertes.marquer-vue');
    Route::post('/alertes/marquer-tout-vue', [AlerteController::class, 'marquerToutVue'])->name('alertes.marquer-tout-vue');
    Route::post('/alertes/check-renouvellements', [AlerteController::class, 'checkRenouvellements'])->name('alertes.check-renouvellements');
    Route::post('/alertes/check-mutations', [AlerteController::class, 'checkMutations'])->name('alertes.check-mutations');
    Route::post('/alertes/generer', [AlerteController::class, 'genererAlertes'])->name('alertes.generer');

    // Contrats
    Route::get('/contrats', [ContratController::class, 'index'])->name('contrats.index');
    Route::post('/contrats', [ContratController::class, 'store'])->name('contrats.store');
    Route::get('/contrats/historique/{militaire}', [ContratController::class, 'historique'])->name('contrats.historique');
    Route::post('/contrats/check-alerts', [ContratController::class, 'checkAndGenerateAlerts'])->name('contrats.check-alerts');
    Route::get('/contrats/stats', [ContratController::class, 'stats'])->name('contrats.stats');
    Route::post('/contrats/annuler-renouvellement', [ContratController::class, 'annulerRenouvellement'])->name('contrats.annuler-renouvellement');

    // Grades
    Route::get('/grades', [GradeController::class, 'index'])->name('grades.index');
    Route::get('/grades/{grade}', [GradeController::class, 'show'])->name('grades.show');
    Route::post('/grades', [GradeController::class, 'store'])->name('grades.store');
    Route::put('/grades/{grade}', [GradeController::class, 'update'])->name('grades.update');

    // Certificats
    Route::get('/certificats', [CertificatController::class, 'index'])->name('certificats.index');
    Route::get('/certificats/{certificat}', [CertificatController::class, 'show'])->name('certificats.show');
    Route::get('/certificats/document/{document}/download', [CertificatDocumentController::class, 'download'])
        ->name('certificats.document.download');

    // Militaires
    Route::get('/militaires/export', [MilitaireController::class, 'export'])->name('militaires.export');
    Route::get('/militaires/export/template', [MilitaireController::class, 'exportTemplate'])->name('militaires.export.template');
    Route::get('/militaires/import/form', [MilitairesImportController::class, 'showForm'])->name('militaires.import');
    Route::post('/militaires/import/process', [MilitairesImportController::class, 'process'])->name('militaires.import.process');
    Route::get('/militaires/import/template/xlsx', [MilitairesImportController::class, 'downloadTemplateXlsx'])->name('militaires.import.template.xlsx');
    Route::get('/militaires/import/template/csv', [MilitairesImportController::class, 'downloadTemplateCsv'])->name('militaires.import.template.csv');
    Route::get('/militaires', [MilitaireController::class, 'index'])->name('militaires.index');
    Route::get('/militaires/create', [MilitaireController::class, 'create'])->name('militaires.create');
    Route::post('/militaires', [MilitaireController::class, 'store'])->name('militaires.store');
    // Fiche introuvable (ancien lien avec numéro, favori, fiche supprimée) : retour à la liste.
    // Même message dans tous les cas, sans indiquer si la fiche existe.
    $ficheIntrouvable = fn () => redirect()->route('militaires.index')
        ->with('error', 'Ce lien de fiche n\'est plus valide. Recherchez le militaire dans la liste.');
    Route::get('/militaires/{militaire}', [MilitaireController::class, 'show'])->name('militaires.show')
        ->missing($ficheIntrouvable);
    Route::get('/militaires/{militaire}/edit', [MilitaireController::class, 'edit'])->name('militaires.edit')
        ->missing($ficheIntrouvable);
    Route::put('/militaires/{militaire}', [MilitaireController::class, 'update'])->name('militaires.update');
    Route::delete('/militaires/{militaire}', [MilitaireController::class, 'destroy'])->name('militaires.destroy');

    // Eligibilites
    Route::get('/eligibilites', [EligibiliteController::class, 'index'])->name('eligibilites.index');
    Route::get('/eligibilites/filtered', [EligibiliteController::class, 'getFiltered'])->name('eligibilites.filtered');
    Route::get('/eligibilites/export', [EligibiliteController::class, 'export'])->name('eligibilites.export');

    // Tableau d'avancement
    Route::get('/avancements', [AvancementController::class, 'index'])->name('avancements.index');
    Route::post('/avancements/save', [AvancementController::class, 'save'])->name('avancements.save');
    Route::get('/avancements/export', [AvancementController::class, 'export'])->name('avancements.export');
    Route::post('/avancements/import', [AvancementController::class, 'import'])->name('avancements.import');
});

// Routes réservées au Super Administrateur
Route::middleware(['auth', 'super_admin'])->group(function () {
    Route::resource('users', App\Http\Controllers\UserController::class)->except(['show']);
    Route::get('/activity-logs', [App\Http\Controllers\ActivityLogController::class, 'index'])->name('activity-logs.index');
});

// Rafraîchissement du jeton CSRF sur la page de connexion
Route::get('/session/csrf-token', function () {
    return response()->json([
        'csrf_token' => csrf_token(),
    ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
})->name('session.csrf-token');

// Routes profil et maintien de session
Route::middleware('auth')->group(function () {
    Route::get('/session/keep-alive', function (\Illuminate\Http\Request $request) {
        $request->session()->put('last_keep_alive', time());

        return response()->json([
            'ok' => true,
            'csrf_token' => csrf_token(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    })->name('session.keep-alive');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
