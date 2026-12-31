<?php

namespace Tests\Feature;

use App\Models\Militaire;
use App\Models\Position;
use App\Models\Region;
use App\Models\Unite;
use App\Models\User;
use App\Support\SpaReferentiel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConfigurationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_creation_unite_detachement_invalide_cache_et_nettoie_region(): void
    {
        $admin = User::factory()->create(['role' => 1]);
        $region = Region::where('code', 'DRTTIA N°3')->firstOrFail();

        // Préchauffer le référentiel SPA
        $avant = SpaReferentiel::tableauxUnites();
        $this->assertNotContains('NOUVELLE STRUCTURE TEST', $avant['B3'] ?? []);

        $this->actingAs($admin)
            ->post(route('configurations.unites.store'), [
                'nom' => 'NOUVELLE STRUCTURE TEST',
                'categorie' => 'detachement',
                'region_id' => $region->id,
                'tableau_spa' => 'B3',
                'type' => 'Structure de détachement',
                'est_operationnelle' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('unites', [
            'nom' => 'NOUVELLE STRUCTURE TEST',
            'categorie' => 'detachement',
            'region_id' => null,
            'tableau_spa' => 'B3',
        ]);

        $apres = SpaReferentiel::tableauxUnites();
        $this->assertContains('NOUVELLE STRUCTURE TEST', $apres['B3'] ?? []);
    }

    public function test_unicite_insensible_a_la_casse_sur_unites_regions_positions(): void
    {
        $admin = User::factory()->create(['role' => 1]);

        $this->actingAs($admin)
            ->post(route('configurations.regions.store'), ['code' => 'drttia n°1', 'nom' => 'Autre'])
            ->assertSessionHasErrors('code');

        $this->actingAs($admin)
            ->post(route('configurations.unites.store'), ['nom' => 'anse', 'categorie' => 'detachement'])
            ->assertSessionHasErrors('nom');

        $this->actingAs($admin)
            ->post(route('configurations.positions.store'), ['nom' => 'en détachement', 'type' => 'administrative'])
            ->assertSessionHasErrors('nom');
    }

    public function test_propre_dttia_force_region_et_efface_tableau_spa(): void
    {
        $admin = User::factory()->create(['role' => 1]);
        $region = Region::where('code', 'DRTTIA N°2')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('configurations.unites.store'), [
                'nom' => '211°CCL/Ségou',
                'categorie' => 'propre_dttia',
                'region_id' => null,
            ])
            ->assertSessionHasErrors('region_id');

        $this->actingAs($admin)
            ->post(route('configurations.unites.store'), [
                'nom' => '211°CCL/Ségou',
                'categorie' => 'propre_dttia',
                'region_id' => $region->id,
                'tableau_spa' => 'B',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('unites', [
            'nom' => '211°CCL/Ségou',
            'categorie' => 'propre_dttia',
            'region_id' => $region->id,
            'tableau_spa' => null,
        ]);

        // Suppression aussi invalide le cache
        $unite = Unite::where('nom', '211°CCL/Ségou')->firstOrFail();
        $vBefore = Militaire::getCacheVersion();
        $this->actingAs($admin)->delete(route('configurations.unites.destroy', $unite))->assertRedirect();
        $this->assertGreaterThan($vBefore, Militaire::getCacheVersion());
    }
}
