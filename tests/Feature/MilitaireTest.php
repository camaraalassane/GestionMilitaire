<?php

namespace Tests\Feature;

use App\Models\Certificat;
use App\Models\CertificatDocument;
use App\Models\Grade;
use App\Models\Militaire;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MilitaireTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Grade::create([
            'nom_grade' => 'Soldat 2',
            'code_grade' => 'S2',
            'ordre' => 1,
            'type_grade' => 'militaire du rang',
            'retraite_obligatoire' => 50,
        ]);

        Grade::create([
            'nom_grade' => 'Sergent',
            'code_grade' => 'SGT',
            'ordre' => 5,
            'type_grade' => 'sous-officier',
            'retraite_obligatoire' => 53,
        ]);
    }

    public function test_can_create_a_militaire(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('militaires.store'), [
            'matricule' => 'MIL-10001',
            'nom' => 'Kouassi',
            'prenom' => 'Jean',
            'date_naissance' => '1995-05-15',
            'date_entree_service' => '2015-01-10',
            'grade_actuel' => 'Soldat 2',
            'statut' => 'actif',
            'telephone' => '+2250102030405',
            'sexe' => 'M',
            'groupe_sanguin' => 'O+',
        ]);

        $response->assertRedirect(route('militaires.index'));

        $this->assertDatabaseHas('militaires', [
            'matricule' => 'MIL-10001',
            'nom' => 'Kouassi',
            'prenom' => 'Jean',
            'statut' => 'actif',
        ]);
    }

    public function test_can_update_a_militaire_including_statut_formation_and_stage(): void
    {
        $user = User::factory()->create();

        $militaire = Militaire::create([
            'matricule' => 'MIL-10002',
            'nom' => 'Yao',
            'prenom' => 'Paul',
            'date_naissance' => '1990-08-20',
            'date_entree_service' => '2012-03-01',
            'grade_actuel' => 'Soldat 2',
            'statut' => 'actif',
        ]);

        $response = $this->actingAs($user)->put(route('militaires.update', $militaire), [
            'matricule' => 'MIL-10002',
            'nom' => 'Yao',
            'prenom' => 'Paul Henri',
            'date_naissance' => '1990-08-20',
            'date_entree_service' => '2012-03-01',
            'grade_actuel' => 'Sergent',
            'date_derniere_promotion' => '2025-01-01',
            'statut' => 'formation',
            'specialite' => 'Transmission',
            'sexe' => 'M',
            'groupe_sanguin' => 'A+',
        ]);

        $response->assertRedirect(route('militaires.show', $militaire));

        $this->assertDatabaseHas('militaires', [
            'id' => $militaire->id,
            'prenom' => 'Paul Henri',
            'grade_actuel' => 'Sergent',
            'statut' => 'actif',
            'position_actuelle' => 'En formation',
            'specialite' => 'Transmission',
        ]);
    }

    public function test_syncing_certificats_preserves_existing_pivot_ids_and_documents(): void
    {
        $user = User::factory()->create();

        $militaire = Militaire::create([
            'matricule' => 'MIL-10003',
            'nom' => 'Konan',
            'prenom' => 'Yves',
            'date_naissance' => '1992-02-10',
            'date_entree_service' => '2014-04-01',
            'grade_actuel' => 'Soldat 2',
            'statut' => 'actif',
        ]);

        $certificat = Certificat::create([
            'nom_certificat' => 'CAT1',
            'niveau_certificat' => 'CAT1',
            'grade_associe' => 'Soldat 2',
            'conditions' => 'Aucune',
        ]);

        // Attacher le certificat initial
        $militaire->certificats()->attach($certificat->id, ['date_obtention' => '2020-01-01']);

        $pivotId = \DB::table('certificat_militaire')
            ->where('militaire_id', $militaire->id)
            ->where('certificat_id', $certificat->id)
            ->value('id');

        $doc = CertificatDocument::create([
            'militaire_certificat_id' => $pivotId,
            'nom_fichier' => 'test_certif.pdf',
            'chemin_fichier' => 'certificats_documents/test.pdf',
            'type_fichier' => 'application/pdf',
            'taille' => 1024,
        ]);

        // Mise à jour du militaire avec ré-envoi du certificat
        $response = $this->actingAs($user)->put(route('militaires.update', $militaire), [
            'matricule' => 'MIL-10003',
            'nom' => 'Konan',
            'prenom' => 'Yves Modified',
            'date_naissance' => '1992-02-10',
            'date_entree_service' => '2014-04-01',
            'grade_actuel' => 'Soldat 2',
            'statut' => 'actif',
            'certificats' => [
                $certificat->id => [
                    'obtenu' => '1',
                    'date_obtention' => '2020-01-01',
                ]
            ]
        ]);

        $response->assertRedirect(route('militaires.show', $militaire));

        // Vérifier que le document n'a PAS été supprimé
        $this->assertDatabaseHas('certificat_documents', [
            'id' => $doc->id,
            'militaire_certificat_id' => $pivotId,
        ]);
    }

    public function test_militaire_whose_retirement_age_is_exceeded_is_automatically_saved_as_retraite(): void
    {
        $user = User::factory()->create();

        // Soldat 2 a une limite de 50 ans.
        // Né en 1970 -> retraite en 2020 (dans le passé).
        $response = $this->actingAs($user)->post(route('militaires.store'), [
            'matricule' => 'MIL-OLD-999',
            'nom' => 'Traoré',
            'prenom' => 'Amadou',
            'date_naissance' => '1970-01-01',
            'date_entree_service' => '1990-01-01',
            'grade_actuel' => 'Soldat 2',
            'statut' => 'actif', // L'utilisateur indique actif
            'telephone' => '+2250102030405',
        ]);

        $response->assertRedirect(route('militaires.index'));

        // Vérifier que le statut a été automatiquement basculé en 'retraité'
        $this->assertDatabaseHas('militaires', [
            'matricule' => 'MIL-OLD-999',
            'statut' => 'retraité',
        ]);
    }

    public function test_anciennete_grade_label_includes_months_and_is_exposed_on_index_and_show(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 31, 12, 0, 0));

        try {
            $user = User::factory()->create(['role' => 1]);

            $militaire = Militaire::create([
                'matricule' => 'MIL-ANC-3M',
                'nom' => 'Camara',
                'prenom' => 'Moussa',
                'date_naissance' => '1995-05-10',
                'date_entree_service' => '2024-02-19',
                'date_derniere_promotion' => '2026-08-31', // 4 mois exacts au 31/12/2026
                'grade_actuel' => 'Sergent',
                'statut' => 'actif',
            ]);

            $this->assertSame('4 mois', $militaire->anciennete_grade_label);
            $this->assertSame('2 ans 10 mois', $militaire->anciennete_service_label);

            $this->actingAs($user)
                ->get(route('militaires.show', $militaire))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('militaires/show')
                    ->where('militaire.anciennete_grade_label', '4 mois')
                    ->where('militaire.anciennete_service_label', '2 ans 10 mois')
                );

            $this->actingAs($user)
                ->get(route('militaires.index'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('militaires/index')
                    ->where('militaires.data.0.anciennete_grade_label', '4 mois')
                    ->where('militaires.data.0.anciennete_service_label', '2 ans 10 mois')
                );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_validation_chronologique_des_dates_de_certificats(): void
    {
        $user = User::factory()->create(['role' => 1]);
        $cat1 = Certificat::create(['nom_certificat' => 'CAT1', 'niveau_certificat' => 'CAT1', 'grade_associe' => 'Caporal', 'conditions' => 'Aucune']);
        $cat2 = Certificat::create(['nom_certificat' => 'CAT2', 'niveau_certificat' => 'CAT2', 'grade_associe' => 'Sergent', 'conditions' => 'Aucune']);

        $militaire = Militaire::create([
            'matricule' => 'MIL-CERT-ORD',
            'nom' => 'Traoré',
            'prenom' => 'Mamadou',
            'date_naissance' => '1994-05-10',
            'date_entree_service' => '2015-01-01',
            'grade_actuel' => 'Sergent-Chef',
            'statut' => 'actif',
        ]);

        // CAT1 (2026) après CAT2 (2024) doit être rejeté
        $this->actingAs($user)->put(route('militaires.update', $militaire), [
            'matricule' => 'MIL-CERT-ORD',
            'nom' => 'Traoré',
            'prenom' => 'Mamadou',
            'date_naissance' => '1994-05-10',
            'date_entree_service' => '2015-01-01',
            'grade_actuel' => 'Sergent-Chef',
            'statut' => 'actif',
            'certificats' => [
                $cat1->id => ['obtenu' => '1', 'date_obtention' => '2026-01-01'],
                $cat2->id => ['obtenu' => '1', 'date_obtention' => '2024-01-01'],
            ],
        ])->assertSessionHasErrors([
            "certificats.{$cat1->id}.date_obtention",
            "certificats.{$cat2->id}.date_obtention",
        ]);

        // CAT1 (2020) avant CAT2 (2024) doit passer
        $this->actingAs($user)->put(route('militaires.update', $militaire), [
            'matricule' => 'MIL-CERT-ORD',
            'nom' => 'Traoré',
            'prenom' => 'Mamadou',
            'date_naissance' => '1994-05-10',
            'date_entree_service' => '2015-01-01',
            'grade_actuel' => 'Sergent-Chef',
            'statut' => 'actif',
            'certificats' => [
                $cat1->id => ['obtenu' => '1', 'date_obtention' => '2020-01-01'],
                $cat2->id => ['obtenu' => '1', 'date_obtention' => '2024-01-01'],
            ],
        ])->assertRedirect(route('militaires.show', $militaire));
    }

    public function test_import_reconnait_codes_grades_et_alias_ces_cre_cmd_gdb(): void
    {
        Grade::create(['nom_grade' => 'Commandant', 'code_grade' => 'CDT', 'ordre' => 15, 'type_grade' => 'officier supérieur', 'retraite_obligatoire' => 62]);
        Grade::create(['nom_grade' => 'Général de brigade', 'code_grade' => 'GBR', 'ordre' => 19, 'type_grade' => 'officier général', 'retraite_obligatoire' => 65]);
        Grade::create(['nom_grade' => 'Capitaine', 'code_grade' => 'CNE', 'ordre' => 14, 'type_grade' => 'officier subalterne', 'retraite_obligatoire' => 60]);

        $import = new \App\Imports\MilitairesImport('ignore');
        $import->collection(collect([
            collect(['matricule' => 'GM-CRE', 'nom' => 'TEST', 'prenom' => 'Cre', 'grade_actuel' => 'CRE', 'statut' => 'actif']),
            collect(['matricule' => 'GM-CES', 'nom' => 'TEST', 'prenom' => 'Ces', 'grade_actuel' => 'CES', 'statut' => 'actif']),
            collect(['matricule' => 'GM-CMD', 'nom' => 'TEST', 'prenom' => 'Cmd', 'grade_actuel' => 'CMD', 'statut' => 'actif']),
            collect(['matricule' => 'GM-CNE', 'nom' => 'TEST', 'prenom' => 'Cne', 'grade_actuel' => 'cne', 'statut' => 'actif']),
            collect(['matricule' => 'GM-GDB', 'nom' => 'TEST', 'prenom' => 'Gdb', 'grade_actuel' => 'GDB', 'statut' => 'actif']),
            collect(['matricule' => 'GM-UNK', 'nom' => 'TEST', 'prenom' => 'Unk', 'grade_actuel' => 'XYZ', 'statut' => 'actif']),
        ]));

        $this->assertSame('Commandant', Militaire::where('matricule', 'GM-CRE')->value('grade_actuel'));
        $this->assertSame('Commandant', Militaire::where('matricule', 'GM-CES')->value('grade_actuel'));
        $this->assertSame('Commandant', Militaire::where('matricule', 'GM-CMD')->value('grade_actuel'));
        $this->assertSame('Capitaine', Militaire::where('matricule', 'GM-CNE')->value('grade_actuel'));
        $this->assertSame('Général de brigade', Militaire::where('matricule', 'GM-GDB')->value('grade_actuel'));
        $this->assertCount(1, $import->getGradesNonReconnus());
        $this->assertSame('GM-UNK', $import->getGradesNonReconnus()[0]['matricule']);
    }

    public function test_changement_de_grade_oblige_a_renseigner_une_nouvelle_date_de_promotion(): void
    {
        $user = User::factory()->create();

        $militaire = Militaire::create([
            'matricule' => 'GRADE-PROMO-01',
            'nom' => 'GOITA',
            'prenom' => 'Youssouf',
            'date_naissance' => '1988-11-23',
            'date_entree_service' => '2011-10-06',
            'date_derniere_promotion' => '2023-01-01',
            'grade_actuel' => 'Commandant',
            'statut' => 'actif',
        ]);

        // 1. Changement de grade sans date de promotion -> refusé
        $this->actingAs($user)->put(route('militaires.update', $militaire), [
            'matricule' => 'GRADE-PROMO-01',
            'nom' => 'GOITA',
            'prenom' => 'Youssouf',
            'date_naissance' => '1988-11-23',
            'date_entree_service' => '2011-10-06',
            'grade_actuel' => 'Lieutenant-colonel',
            'date_derniere_promotion' => '',
            'statut' => 'actif',
        ])->assertSessionHasErrors('date_derniere_promotion');

        // 2. Changement de grade en conservant exactement l'ancienne date -> refusé
        $this->actingAs($user)->put(route('militaires.update', $militaire), [
            'matricule' => 'GRADE-PROMO-01',
            'nom' => 'GOITA',
            'prenom' => 'Youssouf',
            'date_naissance' => '1988-11-23',
            'date_entree_service' => '2011-10-06',
            'grade_actuel' => 'Lieutenant-colonel',
            'date_derniere_promotion' => '2023-01-01',
            'statut' => 'actif',
        ])->assertSessionHasErrors('date_derniere_promotion');

        // 3. Sans changer de grade, on peut modifier un autre champ sans changer la date
        $this->actingAs($user)->put(route('militaires.update', $militaire), [
            'matricule' => 'GRADE-PROMO-01',
            'nom' => 'GOITA',
            'prenom' => 'Youssouf',
            'date_naissance' => '1988-11-23',
            'date_entree_service' => '2011-10-06',
            'grade_actuel' => 'Commandant',
            'date_derniere_promotion' => '2023-01-01',
            'telephone' => '70000000',
            'statut' => 'actif',
        ])->assertRedirect(route('militaires.show', $militaire));

        // 4. Changement de grade avec une nouvelle date de promotion -> accepté
        $this->actingAs($user)->put(route('militaires.update', $militaire), [
            'matricule' => 'GRADE-PROMO-01',
            'nom' => 'GOITA',
            'prenom' => 'Youssouf',
            'date_naissance' => '1988-11-23',
            'date_entree_service' => '2011-10-06',
            'grade_actuel' => 'Lieutenant-colonel',
            'date_derniere_promotion' => '2026-09-01',
            'statut' => 'actif',
        ])->assertRedirect(route('militaires.show', $militaire));

        $fresh = $militaire->fresh();
        $this->assertSame('Lieutenant-colonel', $fresh->grade_actuel);
        $this->assertSame('2026-09-01', $fresh->date_derniere_promotion->format('Y-m-d'));
    }
}
