<?php

namespace Tests\Feature;

use App\Models\Militaire;
use App\Models\User;
use Tests\Concerns\UsesThrowawaySqlite;
use Tests\TestCase;

class RegistreRestaurationTest extends TestCase
{
    use UsesThrowawaySqlite;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useThrowawaySqlite();
        $this->artisan('migrate:fresh');
    }

    public function test_supprimer_une_entree_de_deces_restaure_le_statut(): void
    {
        $this->actingAs(User::factory()->create(['role' => 1]));
        $militaire = Militaire::create([
            'matricule' => 'T-1', 'nom' => 'Test', 'prenom' => 'Un',
            'statut' => 'actif', 'grade_actuel' => 'Caporal',
        ]);

        $this->post(route('prise-armes.registres.store'), [
            'type_registre_code' => 3, 'matricule' => 'T-1', 'nom' => 'Test', 'date_evenement' => '2026-01-10',
        ]);
        $this->assertSame('décédé', $militaire->fresh()->statut);

        $this->delete(route('prise-armes.registres.destroy', \App\Models\RegistreOperationnel::first()));

        $this->assertSame('actif', $militaire->fresh()->statut);
        $this->assertNull($militaire->fresh()->date_deces);
    }

    public function test_registre_disparu_et_captivite_synchronisent_et_restaurent_position_actuelle(): void
    {
        $this->actingAs(User::factory()->create(['role' => 1]));
        $militaire = Militaire::create([
            'matricule' => 'DISP-1', 'nom' => 'Diakite', 'prenom' => 'Test',
            'statut' => 'actif', 'grade_actuel' => 'Caporal',
            'position_actuelle' => 'En activité',
        ]);

        $this->post(route('prise-armes.registres.store'), [
            'type_registre_code' => 1, 'matricule' => 'DISP-1', 'nom' => 'Diakite', 'date_evenement' => '2026-02-15',
        ]);
        $this->assertSame('Porté disparu', $militaire->fresh()->position_actuelle);
        $this->assertSame('actif', $militaire->fresh()->statut);

        $this->delete(route('prise-armes.registres.destroy', \App\Models\RegistreOperationnel::first()));
        $this->assertSame('En activité', $militaire->fresh()->position_actuelle);
    }

    public function test_statut_deserteur_et_procedure_synchronisent_position_et_registre(): void
    {
        $militaire = \App\Models\Militaire::create([
            'matricule' => 'DES-SYNC-1',
            'nom' => 'Traore',
            'prenom' => 'Issa',
            'grade_actuel' => 'Sergent',
            'statut' => 'actif',
            'position_actuelle' => 'En activité',
        ]);

        $militaire->update(['statut' => 'déserteur']);
        $militaire->refresh();

        $this->assertSame('En désertion', $militaire->position_actuelle);
        $this->assertTrue($militaire->estEnActivite());
        $this->assertDatabaseHas('registres_operationnels', [
            'militaire_id' => $militaire->id,
            'type_registre_code' => \App\Models\RegistreOperationnel::TYPE_DESERTION,
            'deleted_at' => null,
        ]);

        $militaire->update(['statut' => 'actif']);
        $militaire->refresh();

        $this->assertSame('En activité', $militaire->position_actuelle);
        $this->assertTrue($militaire->estEnActivite());
        $this->assertSoftDeleted('registres_operationnels', [
            'militaire_id' => $militaire->id,
            'type_registre_code' => \App\Models\RegistreOperationnel::TYPE_DESERTION,
        ]);

        // Un militaire au statut 'actif' peut avoir comme position 'En désertion'
        $militaire->update(['position_actuelle' => 'En désertion']);
        $militaire->refresh();

        $this->assertSame('actif', $militaire->statut);
        $this->assertSame('En désertion', $militaire->position_actuelle);
        $this->assertTrue($militaire->estEnActivite());
        $this->assertSame(1, \App\Models\RegistreOperationnel::where('militaire_id', $militaire->id)
            ->where('type_registre_code', \App\Models\RegistreOperationnel::TYPE_DESERTION)
            ->count());

        $militaire->update(['position_actuelle' => 'En activité']);
        $militaire->refresh();
        $this->assertSame(0, \App\Models\RegistreOperationnel::where('militaire_id', $militaire->id)
            ->where('type_registre_code', \App\Models\RegistreOperationnel::TYPE_DESERTION)
            ->count());

        $militaire->update(['statut' => 'procédure en cours']);
        $militaire->refresh();

        $this->assertSame('Procédure en cours', $militaire->position_actuelle);
        $this->assertTrue($militaire->estEnActivite());
    }
}
