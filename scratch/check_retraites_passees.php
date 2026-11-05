<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$now = Carbon\Carbon::now();
echo "Date actuelle: " . $now->format('Y-m-d') . "\n";

$retraitesPassees = App\Models\Militaire::where('statut', 'actif')->get()->filter(function($m) use ($now) {
    $dateRetraite = $m->calculerDateRetraite();
    return $dateRetraite && $dateRetraite->isPast();
});

echo "Militaires encore 'actifs' avec date_retraite DEPASSEE (dans le passe) : " . $retraitesPassees->count() . "\n";

foreach ($retraitesPassees as $m) {
    $dateRetraite = $m->calculerDateRetraite();
    echo "- {$m->matricule} {$m->nom} {$m->prenom} | Grade: {$m->grade_actuel} | Naiss: {$m->date_naissance?->format('Y-m-d')} (Age: {$m->age}) | Retraite prevue le: {$dateRetraite->format('Y-m-d')} | Statut: {$m->statut}\n";
}

$retraitesCetteAnnee = App\Models\Militaire::where('statut', 'actif')->get()->filter(function($m) use ($now) {
    $dateRetraite = $m->calculerDateRetraite();
    return $dateRetraite && $dateRetraite->year == $now->year;
});
echo "\nMilitaires 'actifs' devant aller a la retraite en 2026 : " . $retraitesCetteAnnee->count() . "\n";
foreach ($retraitesCetteAnnee->take(10) as $m) {
    $dateRetraite = $m->calculerDateRetraite();
    $estPasse = $dateRetraite->isPast() ? 'DEPASSEE' : 'A VENIR';
    echo "- {$m->matricule} {$m->nom} | Retraite: {$dateRetraite->format('Y-m-d')} ($estPasse)\n";
}
