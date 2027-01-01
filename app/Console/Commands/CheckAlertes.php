<?php

namespace App\Console\Commands;

use App\Http\Controllers\MilitaireController;
use App\Models\Alerte;
use App\Models\Militaire;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CheckAlertes extends Command
{
    protected $signature = 'alertes:check';
    protected $description = 'Vérifier et générer les alertes pour tous les militaires sans doublons';

    public function handle(): int
    {
        \Log::info('Début de la commande alertes:check');

        $militaireController = app(MilitaireController::class);
        $now = Carbon::now();
        $retraitesBasculees = 0;
        $buffer = [];

        Militaire::with(['certificats', 'contratActif', 'contrats'])
            ->enActivite()
            ->chunkById(500, function ($militaires) use ($militaireController, &$buffer, &$retraitesBasculees, $now) {
                foreach ($militaires as $militaire) {
                    if ($militaire->estRetraiteDepassee()) {
                        $militaire->statut = 'retraité';
                        $militaire->save();
                        $retraitesBasculees++;
                        \Log::info("Militaire {$militaire->matricule} ({$militaire->nom} {$militaire->prenom}) basculé automatiquement en retraité.");
                        continue;
                    }

                    $militaireController->verifierAlertes($militaire, true, $buffer, $now);
                }
            });

        // Conserver les alertes toujours valides (y compris leur statut est_vue),
        // supprimer les alertes obsolètes/doublons et insérer les nouvelles.
        $existantesRows = Alerte::select('id', 'militaire_id', 'type_alerte', 'message', 'est_vue')
            ->orderByDesc('est_vue')
            ->orderBy('id')
            ->get();

        $existantes = [];
        $aSupprimer = [];
        foreach ($existantesRows as $a) {
            $key = "{$a->militaire_id}|{$a->type_alerte}|{$a->message}";
            if (($a->type_alerte ?? null) === 'mutation' || !isset($buffer[$key]) || isset($existantes[$key])) {
                $aSupprimer[] = (int) $a->id;
                continue;
            }
            $existantes[$key] = true;
        }

        $aInserer = [];
        foreach ($buffer as $key => $row) {
            if (($row['type_alerte'] ?? null) === 'mutation') {
                continue;
            }
            if (!isset($existantes[$key])) {
                $aInserer[] = $row;
                $existantes[$key] = true;
            }
        }

        DB::transaction(function () use ($aSupprimer, $aInserer) {
            foreach (array_chunk($aSupprimer, 500) as $chunk) {
                Alerte::whereIn('id', $chunk)->delete();
            }

            foreach (array_chunk($aInserer, 500) as $chunk) {
                Alerte::insert($chunk);
            }
        });

        $total = count($aInserer);
        $supprimees = count($aSupprimer);

        if ($retraitesBasculees > 0) {
            $this->info("{$retraitesBasculees} militaire(s) ayant dépassé l'âge limite ont été basculés en statut 'retraité'.");
        }

        // Supprimer les vieilles alertes vues
        Alerte::where('est_vue', true)
            ->where('created_at', '<', Carbon::now()->subMonths(3))
            ->delete();

        Cache::forget('alertes:non_vues_count');
        Cache::forget('alertes:non_vues_count_gendarme');
        Cache::forget('dashboard:statistiques_cards');
        Cache::forget('alertes:statistiques_globales');
        Militaire::incrementCacheVersion();

        \Log::info('Alertes vérifiées (alertes:check)', ['nouvelles' => $total, 'supprimees' => $supprimees]);
        $this->info("{$total} nouvelle(s) alerte(s) créée(s), {$supprimees} alerte(s) obsolète(s) supprimée(s).");

        return self::SUCCESS;
    }
}
