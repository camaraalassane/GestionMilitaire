<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Nettoie les fonctions « Elève 1°Année » obsolètes sur des personnels déjà gradés/en poste
     * (hors élèves en formation) et restaure les fonctions/spécialités d'ingénieurs écrasées.
     */
    public function up(): void
    {
        $restaurations = [
            'TTI2495M000825' => [
                'fonction_actuelle' => 'Gestion des Parc informatique',
                'specialite' => 'Ingenieur Informatique Développer',
            ],
            'TTI2496M000827' => [
                'fonction_actuelle' => 'Chef de section Cyber Sécurité',
                'specialite' => 'Administration Réseaux et Systèmes',
            ],
            'TTI2495M000836' => [
                'fonction_actuelle' => 'Chef de section base des donnees',
                'specialite' => 'INGENIEUR BASE DES DONNEES',
            ],
            'TTI2495M000850' => [
                'fonction_actuelle' => 'Chef de section programmation',
                'specialite' => 'INGENIEUR',
            ],
            'TTI2496M000852' => [
                'specialite' => 'Ingenieur Infographie',
            ],
            'TTI2498M000835' => [
                'specialite' => 'Ingenieur',
            ],
            'TTI2498F000837' => [
                'specialite' => 'Ingenieur',
            ],
            'TTI2496M000844' => [
                'specialite' => 'Ingenieur',
            ],
            'TTI2494F000853' => [
                'specialite' => 'Ingenieur',
            ],
            'TTI2302M003510' => [
                'specialite' => 'Ingenieur',
            ],
        ];

        $now = now();

        foreach ($restaurations as $matricule => $fields) {
            $row = DB::table('militaires')
                ->where('matricule', $matricule)
                ->first(['id', 'fonction_actuelle', 'specialite']);

            if (!$row) {
                continue;
            }

            $updates = [];

            if (isset($fields['fonction_actuelle'])) {
                $currentFa = trim((string) ($row->fonction_actuelle ?? ''));
                if ($currentFa === '' || preg_match('/^el[eè]ve\s*1/iu', $currentFa)) {
                    $updates['fonction_actuelle'] = $fields['fonction_actuelle'];
                }
            }

            if (isset($fields['specialite'])) {
                $currentSpec = trim((string) ($row->specialite ?? ''));
                if (
                    $currentSpec === ''
                    || preg_match('/^(SD[\s\-_]?TIC|SD[\s\-_]?ST|TOMBOUCTOU|SEVARE|DIRPA|DRHA|PC\/DTTIA)$/iu', $currentSpec)
                ) {
                    $updates['specialite'] = $fields['specialite'];
                }
            }

            if ($updates !== []) {
                $updates['updated_at'] = $now;
                DB::table('militaires')->where('id', $row->id)->update($updates);
            }
        }

        // Supprimer la mention obsolète "Elève 1°Année" sur les militaires non élèves
        // (déjà gradés et non en position "En formation").
        $staleRows = DB::table('militaires')
            ->whereNull('deleted_at')
            ->whereNotNull('fonction_actuelle')
            ->get(['id', 'grade_actuel', 'position_actuelle', 'fonction_actuelle']);

        foreach ($staleRows as $row) {
            $fa = trim((string) $row->fonction_actuelle);
            if (!preg_match('/^el[eè]ve\s*1[°º]?\s*ann[ée]e$/iu', $fa)) {
                continue;
            }

            $grade = mb_strtolower(trim((string) ($row->grade_actuel ?? '')), 'UTF-8');
            $position = mb_strtolower(trim((string) ($row->position_actuelle ?? '')), 'UTF-8');

            $isEleve = str_contains($grade, 'eleve') || str_contains($grade, 'élève') || $position === 'en formation';
            if (!$isEleve) {
                DB::table('militaires')
                    ->where('id', $row->id)
                    ->update([
                        'fonction_actuelle' => null,
                        'updated_at' => $now,
                    ]);
            }
        }

        if (class_exists(\App\Models\Militaire::class)) {
            \App\Models\Militaire::incrementCacheVersion();
        }
        Cache::flush();
    }

    public function down(): void
    {
        // Migration corrective de données, pas de retour arrière automatique.
    }
};
