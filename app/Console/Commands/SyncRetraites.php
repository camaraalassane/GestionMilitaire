<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Militaire;
use App\Models\Grade;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class SyncRetraites extends Command
{
    protected $signature = 'militaires:sync-retraites {--annee-courante : Basculer aussi ceux qui atteignent la limite au cours de l\'annee en cours}';
    protected $description = 'Bascule automatiquement tous les militaires actifs ayant atteint ou depasse l\'age limite de retraite vers le statut retraite';

    public function handle(): int
    {
        $inclureAnneeCourante = $this->option('annee-courante');
        $this->info("Analyse des militaires actifs..." . ($inclureAnneeCourante ? " (incluant l'annee en cours)" : ""));

        $militaires = Militaire::where('statut', 'actif')->get();
        $total = $militaires->count();
        $bascules = 0;
        $anneeCourante = Carbon::now()->year;

        foreach ($militaires as $militaire) {
            $doitBasculer = false;
            
            if ($militaire->estRetraiteDepassee()) {
                $doitBasculer = true;
            } elseif ($inclureAnneeCourante) {
                $dateRetraite = $militaire->calculerDateRetraite();
                if ($dateRetraite && $dateRetraite->year <= $anneeCourante) {
                    $doitBasculer = true;
                }
            }

            if ($doitBasculer) {
                $militaire->statut = 'retraité';
                $militaire->save();
                $bascules++;
                $this->line(" -> [RETRAITE] {$militaire->matricule} {$militaire->nom} {$militaire->prenom} ({$militaire->grade_actuel}, {$militaire->age} ans)");
            }
        }

        Cache::forget('eligibilites:all_computed_data');
        Cache::forget('dashboard:statistiques');

        $this->newLine();
        if ($bascules > 0) {
            $this->info("Succes : {$bascules} militaire(s) sur {$total} actif(s) ont ete bascules en statut 'retraite'.");
        } else {
            $this->info("Aucun militaire actif n'a depasse l'age limite de retraite parmi les {$total} actifs.");
        }

        return Command::SUCCESS;
    }
}
