<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$gradesDispos = App\Models\Grade::pluck('nom_grade')->toArray();
$gradesMilitaires = App\Models\Militaire::distinct()->pluck('grade_actuel')->toArray();
$diff = array_diff($gradesMilitaires, $gradesDispos);
echo "Grades des militaires inexistants dans la table grades: " . json_encode($diff) . "\n";

foreach ($gradesMilitaires as $gm) {
    $count = App\Models\Militaire::where('grade_actuel', $gm)->count();
    $matched = in_array($gm, $gradesDispos) ? 'OK' : 'INCONNU';
    $retraite = App\Models\Grade::getRetraiteForGrade($gm) ?? 'AUCUNE';
    echo "- '$gm' : $count militaires | Correspondance: $matched | Age retraite: $retraite\n";
}
