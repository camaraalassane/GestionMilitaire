<?php

use App\Models\Militaire;
use App\Models\RegistreOperationnel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // 1. Ajouter les positions manquantes dans la table `positions` (comme Gendarme)
        if (Schema::hasTable('positions')) {
            foreach ([
                [
                    'nom' => 'En désertion',
                    'code' => 'DES',
                    'type' => 'administrative',
                    'description' => 'Absence irrégulière / désertion signalée',
                ],
                [
                    'nom' => 'Procédure en cours',
                    'code' => 'PROC',
                    'type' => 'administrative',
                    'description' => 'Dossier administratif ou disciplinaire en cours de traitement',
                ],
            ] as $pos) {
                $exists = DB::table('positions')
                    ->whereRaw('LOWER(TRIM(nom)) = ?', [mb_strtolower($pos['nom'])])
                    ->exists();
                if (!$exists) {
                    DB::table('positions')->insert(array_merge($pos, [
                        'est_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]));
                }
            }
        }

        if (!Schema::hasTable('militaires')) {
            return;
        }

        // 2. Aligner la position des déserteurs existants sur "En désertion" et les inscrire au registre Désertion
        $deserteurs = DB::table('militaires')
            ->whereNull('deleted_at')
            ->whereRaw("LOWER(TRIM(COALESCE(statut, ''))) IN ('déserteur', 'deserteur')")
            ->get();

        foreach ($deserteurs as $m) {
            DB::table('militaires')
                ->where('id', $m->id)
                ->update(['position_actuelle' => 'En désertion']);

            if (Schema::hasTable('registres_operationnels')) {
                $regExists = DB::table('registres_operationnels')
                    ->whereNull('deleted_at')
                    ->where('type_registre_code', RegistreOperationnel::TYPE_DESERTION)
                    ->where(function ($q) use ($m) {
                        $q->where('militaire_id', $m->id)
                          ->orWhere('matricule', $m->matricule);
                    })
                    ->exists();

                if (!$regExists) {
                    $maxOrdre = (int) DB::table('registres_operationnels')
                        ->where('type_registre_code', RegistreOperationnel::TYPE_DESERTION)
                        ->max('numero_ordre');

                    DB::table('registres_operationnels')->insert([
                        'type_registre_code' => RegistreOperationnel::TYPE_DESERTION,
                        'numero_ordre' => $maxOrdre + 1,
                        'militaire_id' => $m->id,
                        'matricule' => $m->matricule,
                        'prenom' => $m->prenom,
                        'nom' => $m->nom,
                        'grade' => $m->grade_actuel,
                        'date_naissance' => $m->date_naissance,
                        'date_incorporation' => $m->date_entree_service,
                        'unite' => $m->unite,
                        'region' => $m->region,
                        'circonstances' => $m->motif_radiation ?: ($m->observations ?: 'Déserteur'),
                        'observations' => $m->observations,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // 3. Aligner la position des procédures en cours existantes
        DB::table('militaires')
            ->whereNull('deleted_at')
            ->whereRaw("LOWER(TRIM(COALESCE(statut, ''))) IN ('procédure en cours', 'procedure en cours')")
            ->update(['position_actuelle' => 'Procédure en cours']);

        Militaire::incrementCacheVersion();
    }

    public function down(): void
    {
        // Migration de mise en cohérence : pas de retour en arrière souhaitable.
    }
};
