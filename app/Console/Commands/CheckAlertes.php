<?php

namespace App\Console\Commands;

use App\Http\Controllers\MilitaireController;
use App\Models\Alerte;
use App\Models\Militaire;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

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

        // Ne jamais recréer une alerte déjà existante (vue ou non vue) ni les mutations
        $existantes = Alerte::select('militaire_id', 'type_alerte', 'message')
            ->get()
            ->mapWithKeys(fn ($a) => ["{$a->militaire_id}|{$a->type_alerte}|{$a->message}" => true])
            ->all();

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

        foreach (array_chunk($aInserer, 500) as $chunk) {
            Alerte::insert($chunk);
        }

        $total = count($aInserer);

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

        \Log::info('Alertes vérifiées (alertes:check)', ['nouvelles' => $total]);
        $this->info("{$total} nouvelle(s) alerte(s) créée(s).");

        return self::SUCCESS;
    }
}
