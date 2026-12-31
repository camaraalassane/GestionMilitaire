<?php

namespace Tests\Feature;

use App\Models\Grade;
use App\Models\Militaire;
use App\Models\Region;
use App\Models\RegistreOperationnel;
use App\Models\Unite;
use App\Models\User;
use App\Support\SpaReferentiel;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\UsesThrowawaySqlite;
use Tests\TestCase;

class CorrectifsPerformanceEtRegistresTest extends TestCase
{
    use UsesThrowawaySqlite;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useThrowawaySqlite();
        $this->artisan('migrate:fresh');
        $this->actingAs(User::factory()->create(['role' => 1]));
    }

    private function militaire(string $matricule = 'T-1'): Militaire
    {
        return Militaire::create([
            'matricule' => $matricule, 'nom' => 'Test', 'prenom' => 'Un',
            'statut' => 'actif', 'grade_actuel' => 'Caporal',
        ]);
    }

    private function declarerDeces(string $matricule = 'T-1'): void
    {
        $this->post(route('prise-armes.registres.store'), [
            'type_registre_code' => 3, 'matricule' => $matricule, 'nom' => 'Test', 'date_evenement' => '2026-01-10',
        ]);
    }

    public function test_une_correction_manuelle_du_statut_est_conservee_a_la_suppression(): void
    {
        $militaire = $this->militaire();
        $this->declarerDeces();
        $this->assertSame('décédé', $militaire->fresh()->statut);

        // Erreur de saisie corrigée à la main : le militaire est de nouveau en mission
        $militaire->fresh()->forceFill(['statut' => 'en mission'])->save();

        $this->delete(route('prise-armes.registres.destroy', RegistreOperationnel::first()));

        $this->assertSame('en mission', $militaire->fresh()->statut);
    }

    public function test_supprimer_l_entree_restaure_le_statut_quand_il_n_a_pas_ete_modifie(): void
    {
        $militaire = $this->militaire();
        $this->declarerDeces();

        $this->delete(route('prise-armes.registres.destroy', RegistreOperationnel::first()));

        $this->assertSame('actif', $militaire->fresh()->statut);
    }

    public function test_la_normalisation_est_stable_apres_memoisation(): void
    {
        $premier = SpaReferentiel::normalizeRegion('DRTTIA N°1');
        $second = SpaReferentiel::normalizeRegion('DRTTIA N°1');

        $this->assertSame($premier, $second);
    }

    public function test_l_import_groupe_l_invalidation_du_cache_en_une_seule_fois(): void
    {
        $avant = Militaire::getCacheVersion();

        Militaire::withoutCacheInvalidation(function () {
            $this->militaire('T-10');
            $this->militaire('T-11');
            $this->militaire('T-12');
        });

        // Une seule incrémentation pour les trois créations (pas trois)
        $this->assertSame($avant + 1, Militaire::getCacheVersion());
    }

    public function test_aucune_invalidation_si_rien_n_a_change_pendant_la_pause(): void
    {
        $avant = Militaire::getCacheVersion();

        Militaire::withoutCacheInvalidation(fn () => null);

        $this->assertSame($avant, Militaire::getCacheVersion());
    }

    public function test_la_recherche_du_registre_accepte_plusieurs_mots(): void
    {
        Militaire::create([
            'matricule' => 'T-20', 'nom' => 'Traore', 'prenom' => 'Aminata Fatoumata',
            'statut' => 'actif', 'grade_actuel' => 'Caporal',
        ]);

        $response = $this->getJson(route('prise-armes.lookup-militaire', ['search' => 'Traore Aminata']));

        $response->assertOk();
        $this->assertStringContainsString('T-20', $response->getContent());
    }

    public function test_retraites_n_et_n1_sont_calcules_correctement_en_un_passage(): void
    {
        Grade::firstOrCreate(
            ['nom_grade' => 'Caporal'],
            ['code_grade' => 'CAL', 'type_grade' => 'militaire du rang', 'ordre' => 3, 'retraite_obligatoire' => 50]
        );

        $annee = (int) now()->year;
        $retN = Militaire::create([
            'matricule' => 'RET-N', 'nom' => 'Retraite', 'prenom' => 'AnneeN',
            'statut' => 'actif', 'grade_actuel' => 'Caporal',
            'date_naissance' => ($annee - 50) . '-05-15',
        ]);
        $retN1 = Militaire::create([
            'matricule' => 'RET-N1', 'nom' => 'Retraite', 'prenom' => 'AnneeN1',
            'statut' => 'actif', 'grade_actuel' => 'Caporal',
            'date_naissance' => ($annee + 1 - 50) . '-05-15',
        ]);
        Militaire::create([
            'matricule' => 'JEUNE-1', 'nom' => 'Actif', 'prenom' => 'Jeune',
            'statut' => 'actif', 'grade_actuel' => 'Caporal',
            'date_naissance' => ($annee - 30) . '-05-15',
        ]);

        $this->get(route('militaires.index', ['statut' => 'retraites_n']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('militaires.data', 1)
                ->where('militaires.data.0.matricule', $retN->matricule)
                ->where('statistiques.retraites_n', 1)
                ->where('statistiques.retraites_n1', 1)
            );

        $this->get(route('militaires.index', ['statut' => 'retraites_n1']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('militaires.data', 1)
                ->where('militaires.data.0.matricule', $retN1->matricule)
            );
    }

    public function test_normalisation_region_a_deux_chiffres_apres_ajout_en_configuration(): void
    {
        Region::create([
            'code' => 'DRTTIA N°10',
            'nom' => '10ème Région',
            'ordre' => 10,
        ]);

        $this->assertSame('DRTTIA N°10', SpaReferentiel::normalizeRegion('10ème région'));
        $this->assertSame('DRTTIA N°10', SpaReferentiel::normalizeRegion('RM10'));
        $this->assertSame('DRTTIA N°10', SpaReferentiel::normalizeRegion('DRTTIA 10'));
    }

    public function test_referentiel_spa_synchronise_stages_formations_unites_regions_et_grades_depuis_base(): void
    {
        $region = Region::create([
            'code' => 'DRTTIA N°9',
            'nom' => 'DRTTIA N°9 — Bougouni',
            'ordre' => 9,
        ]);

        Unite::create([
            'nom' => 'STAGE SPECIAL',
            'categorie' => 'stage',
            'est_operationnelle' => true,
        ]);
        Unite::create([
            'nom' => 'ACADEMIE MILITAIRE',
            'categorie' => 'formation',
            'est_operationnelle' => true,
        ]);
        Unite::create([
            'nom' => '911°CCL/Bougouni',
            'categorie' => 'propre_dttia',
            'region_id' => $region->id,
            'est_operationnelle' => true,
        ]);

        $grade = Grade::create([
            'code_grade' => 'GDD',
            'nom_grade' => 'Général de Division (Test)',
            'type_grade' => 'officier général',
            'ordre' => 20,
        ]);

        $stages = SpaReferentiel::unitesStageGroupedOptions()[0]['items'] ?? [];
        $this->assertContains('STAGE SPECIAL', array_column($stages, 'value'));

        $formations = SpaReferentiel::unitesFormationGroupedOptions()[0]['items'] ?? [];
        $this->assertContains('ACADEMIE MILITAIRE', array_column($formations, 'value'));

        $dttia = SpaReferentiel::unitesDttiaParRegionData();
        $this->assertSame('DRTTIA N°9 — Bougouni', $dttia['byRegion']['DRTTIA N°9'][0]['label'] ?? null);
        $this->assertSame('DRTTIA N°9', $dttia['uniteToRegion']['911°ccl/bougouni'] ?? null);

        $this->assertSame('GDD', SpaReferentiel::resolveGradeSpaCode('militaire', $grade->id, null));
        $this->assertSame('Général de Division (Test)', SpaReferentiel::gradesLibelles()['GDD'] ?? null);

        $this->assertSame('EMGA', SpaReferentiel::normalizeUnite('EM/GA'));
        $this->assertSame('MAECI', SpaReferentiel::normalizeUnite('EMBASSADEUR TURQUIE'));
    }
}
