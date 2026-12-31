<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$export = new \App\Exports\SituationPriseArmesExport('global', 2026);
$tmpFile = sys_get_temp_dir() . '/test_spa_verify2.xlsx';
$raw = \Maatwebsite\Excel\Facades\Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX);
file_put_contents($tmpFile, $raw);

$ss = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpFile);
foreach (['SPA', 'Tableaux ', 'ETAT PERSONNEL FEMININ'] as $sname) {
    $ws = $ss->getSheetByName($sname);
    echo "{$sname}: R={$ws->getHighestRow()}, C={$ws->getHighestColumn()}, Breaks=[" . implode(',', array_keys($ws->getBreaks())) . "]\n";
}
@unlink($tmpFile);
