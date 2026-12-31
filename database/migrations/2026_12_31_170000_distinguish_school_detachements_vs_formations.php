<?php

use App\Models\Militaire;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('militaires')) {
            return;
        }

        $now = now();
        $rows = DB::table('militaires')
            ->whereNull('deleted_at')
            ->whereIn('unite', ['ECOLE DE GUERRE', 'EAO', 'EMIA', 'ESO', 'PMK'])
            ->get(['id', 'grade_actuel', 'fonction_actuelle', 'observations', 'position_actuelle']);

        foreach ($rows as $row) {
            $gLow = mb_strtolower((string) ($row->grade_actuel ?? ''));
            $fLow = mb_strtolower((string) ($row->fonction_actuelle ?? ''));
            $obs = (string) ($row->observations ?? '');

            $isEleve = str_contains($gLow, 'eleve')
                || str_contains($gLow, 'élève')
                || str_contains($fLow, 'elève')
                || str_contains($fLow, 'élève');
            $hasSm = (bool) preg_match('/\bH?SM\b/i', $obs);
            $isStaffFunc = (bool) preg_match('/\b(ip|directeur|professeur|informaticien|planton|pmk)\b/i', $fLow);

            if (!$isEleve && ($hasSm || $isStaffFunc) && $row->position_actuelle !== 'En détachement') {
                DB::table('militaires')->where('id', $row->id)->update([
                    'position_actuelle' => 'En détachement',
                    'updated_at' => $now,
                ]);
            }
        }

        Militaire::incrementCacheVersion();
    }

    public function down(): void
    {
        // Migration de distinction encadrement détaché en école vs élèves en formation.
    }
};
