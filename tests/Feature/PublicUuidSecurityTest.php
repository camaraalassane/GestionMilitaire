<?php

namespace Tests\Feature;

use App\Models\Certificat;
use App\Models\CertificatDocument;
use App\Models\Contrat;
use App\Models\Grade;
use App\Models\Militaire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Les fiches et documents ne doivent plus être accessibles via un ID séquentiel.
 */
class PublicUuidSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Militaire $militaire;
    private Grade $grade;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['inertia.testing.ensure_pages_exist' => false]);

        $this->admin = User::factory()->create();
        $this->admin->forceFill(['role' => 2])->save();

        $this->grade = Grade::create([
            'nom_grade' => 'Sergent', 'code_grade' => 'SGT', 'ordre' => 5,
            'type_grade' => 'sous-officier', 'retraite_obligatoire' => 53,
        ]);

        $this->militaire = Militaire::create([
            'matricule' => 'SEC-001', 'nom' => 'TEST', 'prenom' => 'Uuid',
            'date_naissance' => now()->subYears(30)->format('Y-m-d'),
            'date_entree_service' => now()->subYears(6)->format('Y-m-d'),
            'grade_actuel' => 'Sergent', 'statut' => 'actif',
        ]);
    }

    public function test_sequential_ids_are_rejected_on_every_militaire_route(): void
    {
        $id = $this->militaire->id;
        $this->actingAs($this->admin);

        // Pages : retour à la liste avec un message identique, sans afficher la fiche
        foreach (["/militaires/{$id}", "/militaires/{$id}/edit", '/militaires/' . Str::uuid()] as $url) {
            $this->get($url)
                ->assertRedirect(route('militaires.index'))
                ->assertSessionHas('error', 'Ce lien de fiche n\'est plus valide. Recherchez le militaire dans la liste.');
        }
        $this->get(route('militaires.index'))->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('flash.error', fn ($v) => $v !== null)->etc());
        $this->put("/militaires/{$id}", [])->assertNotFound();
        $this->delete("/militaires/{$id}")->assertNotFound();
        $this->get("/contrats/historique/{$id}")->assertNotFound();

        $this->assertNotSoftDeleted($this->militaire);
    }

    public function test_uuid_opens_pages_and_pages_expose_it(): void
    {
        $uuid = $this->militaire->uuid;
        $this->assertTrue(Str::isUuid($uuid, 4));
        $this->actingAs($this->admin);

        $this->get("/militaires/{$uuid}")->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('militaire.uuid', $uuid)->etc());
        $this->get("/militaires/{$uuid}/edit")->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('militaire.uuid', $uuid)->etc());
        $this->get('/militaires')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('militaires.data.0.uuid', $uuid)->etc());
        $this->get("/grades/{$this->grade->id}")->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('militaires.data.0.uuid', $uuid)->etc());
        $this->get("/contrats/historique/{$uuid}")->assertOk();

        $this->militaire->alertes()->create([
            'type_alerte' => 'contrat', 'message' => 'x',
            'date_echeance' => now()->addMonth(), 'est_vue' => false,
        ]);
        $this->get('/alertes')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('alertes.data.0.militaire.uuid', $uuid)->etc());

        foreach (['promotions', 'formations', 'retraites', 'contrats'] as $type) {
            foreach ($this->getJson("/eligibilites/filtered?type={$type}")->assertOk()->json('data') as $item) {
                $this->assertSame($uuid, $item['militaire']['uuid']);
            }
        }

        $this->delete("/militaires/{$uuid}")->assertRedirect(route('militaires.index'));
        $this->assertSoftDeleted($this->militaire);
    }

    public function test_list_sends_photo_url(): void
    {
        $this->militaire->forceFill(['photo' => 'militaires/photos/a.jpg'])->save();
        $this->actingAs($this->admin);

        $this->get('/militaires')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('militaires.data.0.photo_url', asset('storage/militaires/photos/a.jpg'))->etc());
    }

    public function test_contract_flow_only_accepts_uuid(): void
    {
        $this->actingAs($this->admin);
        $data = ['date_debut' => now()->format('Y-m-d'), 'duree_annees' => 5];

        $this->post('/contrats', $data + ['militaire_uuid' => (string) $this->militaire->id])
            ->assertSessionHasErrors('militaire_uuid');
        $this->assertSame(0, Contrat::count());

        $this->get("/contrats?militaire={$this->militaire->id}&openModal=1")->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('militaireCible', null)->etc());
        $this->get("/contrats?militaire={$this->militaire->uuid}&openModal=1")->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('militaireCible.uuid', $this->militaire->uuid)->etc());

        $this->post('/contrats', $data + ['militaire_uuid' => $this->militaire->uuid])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, Contrat::where('militaire_id', $this->militaire->id)->count());

        $contratId = Contrat::first()->id;
        $this->get("/contrats/{$contratId}")->assertNotFound();

        $this->post('/contrats/annuler-renouvellement', ['militaire_uuid' => $this->militaire->uuid])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Contrat::where('militaire_id', $this->militaire->id)->count());
    }

    public function test_documents_are_only_downloadable_by_uuid_and_by_admins(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('certificats_documents/a.pdf', 'contenu');

        $certificat = Certificat::create([
            'nom_certificat' => 'CAT1', 'niveau_certificat' => 'CAT1',
            'grade_associe' => 'Sergent', 'conditions' => 'Aucune',
        ]);
        $this->militaire->certificats()->attach($certificat->id, ['date_obtention' => '2020-01-01']);

        $document = CertificatDocument::create([
            'militaire_certificat_id' => DB::table('certificat_militaire')->value('id'),
            'nom_fichier' => 'a.pdf', 'chemin_fichier' => 'certificats_documents/a.pdf',
        ]);

        $this->get("/certificats/document/{$document->uuid}/download")->assertRedirect(route('login'));
        $this->get("/militaires/{$this->militaire->uuid}")->assertRedirect(route('login'));

        $this->actingAs($this->admin);
        $this->get("/certificats/document/{$document->id}/download")->assertNotFound();
        $this->get("/certificats/document/{$document->uuid}/download")->assertOk()->assertDownload('a.pdf');
        $this->get("/militaires/{$this->militaire->uuid}")
            ->assertInertia(fn (Assert $p) => $p->where('certificats.0.document_uuid', $document->uuid)->etc());
    }
}
