<?php

namespace Tests\Feature;

use App\Http\Controllers\MilitaireController;
use App\Models\Alerte;
use App\Models\Grade;
use App\Models\Militaire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AlerteDeduplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Grade::create([
            'nom_grade' => 'Lieutenant',
            'code_grade' => 'LTN',
            'ordre' => 11,
            'type_grade' => 'officier subalterne',
            'retraite_obligatoire' => 57,
        ]);
    }

    public function test_verifier_alertes_ne_cree_pas_de_doublon_ni_de_double_texte_conditions_remplies(): void
    {
        $militaire = Militaire::create([
            'matricule' => 'TTI-ALERT-01',
            'nom' => 'Camara',
            'prenom' => 'Thiefing',
            'date_naissance' => now()->subYears(32)->format('Y-m-d'),
            'date_entree_service' => now()->subYears(8)->format('Y-m-d'),
            'date_derniere_promotion' => now()->subYears(2)->format('Y-m-d'),
            'grade_actuel' => 'Lieutenant',
            'statut' => 'actif',
        ]);

        $controller = app(MilitaireController::class);
        $controller->verifierAlertes($militaire);
        $controller->verifierAlertes($militaire);

        $alertes = Alerte::where('militaire_id', $militaire->id)->get();
        $this->assertCount(1, $alertes);
        $this->assertStringContainsString('(conditions remplies) - Formation Cour d\'Application', $alertes->first()->message);
        $this->assertStringNotContainsString('conditions remplies le conditions remplies', $alertes->first()->message);
    }

    public function test_generer_alertes_et_command_alertes_check_restent_idempotents(): void
    {
        $admin = User::factory()->create(['role' => 1]);

        $militaire = Militaire::create([
            'matricule' => 'TTI-ALERT-02',
            'nom' => 'Diallo',
            'prenom' => 'Ibrahim',
            'date_naissance' => now()->subYears(33)->format('Y-m-d'),
            'date_entree_service' => now()->subYears(9)->format('Y-m-d'),
            'date_derniere_promotion' => now()->subYears(1)->format('Y-m-d'),
            'grade_actuel' => 'Lieutenant',
            'statut' => 'actif',
        ]);

        $this->actingAs($admin)->post(route('alertes.generer'))->assertRedirect();
        $countAfterGenerer = Alerte::where('militaire_id', $militaire->id)->count();
        $this->assertSame(1, $countAfterGenerer);

        // Marquer comme vue et relancer la tâche planifiée : l'alerte ne doit ni être dupliquée ni réapparaître en double format
        Alerte::where('militaire_id', $militaire->id)->update(['est_vue' => true]);
        Artisan::call('alertes:check');

        $this->assertSame(1, Alerte::where('militaire_id', $militaire->id)->count());
        $this->assertTrue((bool) Alerte::where('militaire_id', $militaire->id)->value('est_vue'));

        // Ajouter une alerte obsolète d'une année passée et vérifier qu'alertes:check la supprime
        Alerte::create([
            'militaire_id' => $militaire->id,
            'type_alerte' => 'promotion',
            'message' => 'Proposable pour 2020 (obsolète) - Promotion à Capitaine',
            'date_echeance' => now()->subYears(5),
            'est_vue' => false,
        ]);

        Artisan::call('alertes:check');

        $this->assertSame(1, Alerte::where('militaire_id', $militaire->id)->count());
        $this->assertDatabaseMissing('alertes', [
            'militaire_id' => $militaire->id,
            'message' => 'Proposable pour 2020 (obsolète) - Promotion à Capitaine',
        ]);
    }
}
