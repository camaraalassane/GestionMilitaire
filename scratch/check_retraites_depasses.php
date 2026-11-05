<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Total militaires: " . App\Models\Militaire::count() . "\n";
echo "Repartition statuts: " . json_encode(App\Models\Militaire::selectRaw('statut, count(*) as count')->groupBy('statut')->pluck('count', 'statut')) . "\n";

$depasses = App\Models\Militaire::where('statut', 'actif')->get()->filter(function($m) {
    $ageRetraite = App\Models\Grade::getRetraiteForGrade($m->grade_actuel);
    if (!$ageRetraite || !$m->date_naissance) return false;
    return $m->age >= $ageRetraite;
});

echo "Actifs dont age >= limite: " . $depasses->count() . "\n";
foreach ($depasses->take(10) as $d) {
    echo "- {$d->matricule} {$d->nom} {$d->prenom} | Grade: {$d->grade_actuel} | Age: {$d->age} | Limite: " . App\Models\Grade::getRetraiteForGrade($d->grade_actuel) . " | Naissance: " . $d->date_naissance?->format('Y-m-d') . "\n";
}
