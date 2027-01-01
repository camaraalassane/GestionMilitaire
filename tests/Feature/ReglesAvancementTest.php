<?php

namespace Tests\Feature;

use App\Http\Controllers\AvancementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EligibiliteController;
use App\Http\Controllers\MilitaireController;
use App\Models\Alerte;
use App\Models\Certificat;
use App\Models\Grade;
use App\Models\Militaire;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\UsesThrowawaySqlite;
use Tests\TestCase;

class ReglesAvancementTest extends TestCase
{
    use UsesThrowawaySqlite;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useThrowawaySqlite();

        Cache::flush();
        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->integer('role')->default(2);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->string('nom_grade');
            $table->string('code_grade')->nullable();
            $table->string('type_grade')->nullable();
            $table->integer('ordre')->default(1);
            $table->integer('retraite_obligatoire')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('militaires', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('matricule')->unique();
            $table->string('mle_grm')->nullable();
            $table->string('nom');
            $table->string('prenom');
            $table->string('photo_url')->nullable();
            $table->date('date_naissance')->nullable();
            $table->date('date_entree_service')->nullable();
            $table->string('grade_actuel')->nullable();
            $table->foreignId('grade_id')->nullable();
            $table->string('categorie')->nullable();
            $table->string('type_personnel')->default('militaire');
            $table->date('date_derniere_promotion')->nullable();
            $table->string('statut')->default('actif');
            $table->string('position_actuelle')->nullable();
            $table->string('fonction_actuelle')->nullable();
            $table->string('unite')->nullable();
            $table->string('region')->nullable();
            $table->boolean('a_permis_conduire')->default(false);
            $table->boolean('antecedent_judiciaire')->default(false);
            $table->boolean('antecedent_disciplinaire')->default(false);
            $table->json('diplomes_academiques')->nullable();
            $table->json('decorations')->nullable();
            $table->date('date_deces')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('certificats', function (Blueprint $table) {
            $table->id();
            $table->string('nom_certificat');
            $table->string('niveau_certificat')->nullable();
            $table->timestamps();
        });

        Schema::create('certificat_militaire', function (Blueprint $table) {
            $table->id();
            $table->foreignId('militaire_id');
            $table->foreignId('certificat_id');
            $table->date('date_obtention')->nullable();
            $table->timestamps();
        });

        Schema::create('alertes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('militaire_id');
            $table->string('type_alerte')->nullable();
            $table->text('message')->nullable();
            $table->date('date_echeance')->nullable();
            $table->boolean('est_vue')->default(false);
            $table->timestamps();
        });

        Schema::create('contrats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('militaire_id');
            $table->string('statut')->nullable();
            $table->date('date_debut')->nullable();
            $table->date('date_fin')->nullable();
            $table->timestamps();
        });

        Schema::create('avancements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('militaire_id');
            $table->integer('annee');
            $table->string('grade_actuel')->nullable();
            $table->string('grade_cible')->nullable();
            $table->decimal('points_fonction_actuelle', 8, 2)->default(0);
            $table->decimal('note_rendement', 8, 2)->default(0);
            $table->decimal('bonus_dernier_emploi', 8, 2)->default(0);
            $table->decimal('points_diplomes', 8, 2)->default(0);
            $table->decimal('points_decorations', 8, 2)->default(0);
            $table->decimal('points_anciennete_grade', 8, 2)->default(0);
            $table->integer('jours_punition')->default(0);
            $table->decimal('malus_punition', 8, 2)->default(0);
            $table->decimal('points_limite_age', 8, 2)->default(0);
            $table->decimal('total_points', 8, 2)->default(0);
            $table->integer('rang')->nullable();
            $table->timestamps();
        });

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin-regles@test.local',
            'password' => bcrypt('password'),
            'role' => 1,
        ]);

        Grade::insert([
            ['nom_grade' => 'Soldat 2', 'code_grade' => 'Sdt2', 'type_grade' => 'militaire du rang', 'ordre' => 1, 'retraite_obligatoire' => 50],
            ['nom_grade' => 'Soldat 1', 'code_grade' => 'Sdt1', 'type_grade' => 'militaire du rang', 'ordre' => 2, 'retraite_obligatoire' => 50],
            ['nom_grade' => 'Caporal', 'code_grade' => 'Cpl', 'type_grade' => 'militaire du rang', 'ordre' => 3, 'retraite_obligatoire' => 50],
            ['nom_grade' => 'Caporal-chef', 'code_grade' => 'Cpl-Chef', 'type_grade' => 'militaire du rang', 'ordre' => 4, 'retraite_obligatoire' => 50],
            ['nom_grade' => 'Sergent', 'code_grade' => 'Sgt', 'type_grade' => 'sous-officier', 'ordre' => 6, 'retraite_obligatoire' => 53],
            ['nom_grade' => 'Sergent-Chef', 'code_grade' => 'Sch', 'type_grade' => 'sous-officier', 'ordre' => 7, 'retraite_obligatoire' => 53],
            ['nom_grade' => 'Adjudant', 'code_grade' => 'Adj', 'type_grade' => 'sous-officier', 'ordre' => 8, 'retraite_obligatoire' => 56],
            ['nom_grade' => 'Adjudant-Chef', 'code_grade' => 'AdC', 'type_grade' => 'sous-officier', 'ordre' => 9, 'retraite_obligatoire' => 56],
            ['nom_grade' => 'Adjudant-Chef major', 'code_grade' => 'ACM', 'type_grade' => 'sous-officier', 'ordre' => 10, 'retraite_obligatoire' => 58],
            ['nom_grade' => 'Sous-lieutenant', 'code_grade' => 'SLt', 'type_grade' => 'officier subalterne', 'ordre' => 12, 'retraite_obligatoire' => 60],
            ['nom_grade' => 'Lieutenant-colonel', 'code_grade' => 'LCL', 'type_grade' => 'officier supérieur', 'ordre' => 16, 'retraite_obligatoire' => 60],
            ['nom_grade' => 'Colonel', 'code_grade' => 'COL', 'type_grade' => 'officier supérieur', 'ordre' => 17, 'retraite_obligatoire' => 60],
        ]);
    }

    public function test_regles_avancement_sous_officiers_et_rang_alignees_sur_tous_les_modules(): void
    {
        $cat1 = Certificat::create(['nom_certificat' => 'CAT1', 'niveau_certificat' => 'CAT1']);
        $cat2 = Certificat::create(['nom_certificat' => 'CAT2', 'niveau_certificat' => 'CAT2']);
        $ba2 = Certificat::create(['nom_certificat' => 'BA2', 'niveau_certificat' => 'BA2']);

        $y = Carbon::now()->year;

        // 1. Soldat 2 avec 5 ans service + CAT1 -> Caporal
        $s2 = Militaire::create([
            'matricule' => 'S2-OK',
            'nom' => 'SOL2',
            'prenom' => 'Alpha',
            'date_naissance' => ($y - 28) . '-01-01',
            'date_entree_service' => ($y - 5) . '-01-01',
            'date_derniere_promotion' => ($y - 2) . '-01-01',
            'grade_actuel' => 'Soldat 2',
            'statut' => 'actif',
        ]);
        $s2->certificats()->attach($cat1->id);

        // 2. Caporal avec CAT2 seul (dernier diplôme) + 3 ans grade + age < 47 -> Sergent
        $cplSgt = Militaire::create([
            'matricule' => 'CPL-SGT',
            'nom' => 'CAP1',
            'prenom' => 'Bravo',
            'date_naissance' => ($y - 35) . '-01-01',
            'date_entree_service' => ($y - 10) . '-01-01',
            'date_derniere_promotion' => ($y - 3) . '-01-01',
            'grade_actuel' => 'Caporal',
            'statut' => 'actif',
        ]);
        $cplSgt->certificats()->attach($cat2->id);

        // 3. Caporal avec CAT2 mais age >= 47 -> non proposable Sergent ni Caporal-chef
        $cplTropAge = Militaire::create([
            'matricule' => 'CPL-AGE47',
            'nom' => 'CAP2',
            'prenom' => 'Charlie',
            'date_naissance' => ($y - 47) . '-01-01',
            'date_entree_service' => ($y - 20) . '-01-01',
            'date_derniere_promotion' => ($y - 4) . '-01-01',
            'grade_actuel' => 'Caporal',
            'statut' => 'actif',
        ]);
        $cplTropAge->certificats()->attach($cat2->id);

        // 4. Caporal avec CAT1 (sans CAT2) + age >= 47 + 3 ans grade -> Caporal-chef
        $cplChef = Militaire::create([
            'matricule' => 'CPL-CHEF',
            'nom' => 'CAP3',
            'prenom' => 'Delta',
            'date_naissance' => ($y - 48) . '-01-01',
            'date_entree_service' => ($y - 20) . '-01-01',
            'date_derniere_promotion' => ($y - 3) . '-01-01',
            'grade_actuel' => 'Caporal',
            'statut' => 'actif',
        ]);
        $cplChef->certificats()->attach($cat1->id);

        // 5. Adjudant-Chef avec BA2 + 3 ans grade + age >= 45 (sans CIA) -> Adjudant-Chef major
        $adcMajor = Militaire::create([
            'matricule' => 'ADC-MAJ',
            'nom' => 'ADC1',
            'prenom' => 'Echo',
            'date_naissance' => ($y - 45) . '-01-01',
            'date_entree_service' => ($y - 20) . '-01-01',
            'date_derniere_promotion' => ($y - 3) . '-01-01',
            'grade_actuel' => 'Adjudant-Chef',
            'statut' => 'actif',
        ]);
        $adcMajor->certificats()->attach($ba2->id);

        // 6. Adjudant-Chef avec BA2 + 2 ans grade seulement + age >= 45 -> PAS encore éligible (il faut 3 ans)
        $adc2ans = Militaire::create([
            'matricule' => 'ADC-2ANS',
            'nom' => 'ADC2',
            'prenom' => 'Foxtrot',
            'date_naissance' => ($y - 46) . '-01-01',
            'date_entree_service' => ($y - 20) . '-01-01',
            'date_derniere_promotion' => ($y - 2) . '-01-01',
            'grade_actuel' => 'Adjudant-Chef',
            'statut' => 'actif',
        ]);
        $adc2ans->certificats()->attach($ba2->id);

        // 7. Adjudant-Chef avec BA2 + 3 ans grade + age < 45 + 15 ans service -> Sous-lieutenant
        $adcSlt = Militaire::create([
            'matricule' => 'ADC-SLT',
            'nom' => 'ADC3',
            'prenom' => 'Golf',
            'date_naissance' => ($y - 40) . '-01-01',
            'date_entree_service' => ($y - 15) . '-01-01',
            'date_derniere_promotion' => ($y - 3) . '-01-01',
            'grade_actuel' => 'Adjudant-Chef',
            'statut' => 'actif',
        ]);
        $adcSlt->certificats()->attach($ba2->id);

        // 8. Adjudant-Chef major avec BA2 + 2 ans grade + 15 ans service -> Sous-lieutenant
        $acmSlt = Militaire::create([
            'matricule' => 'ACM-SLT',
            'nom' => 'ACM1',
            'prenom' => 'Hotel',
            'date_naissance' => ($y - 50) . '-01-01',
            'date_entree_service' => ($y - 22) . '-01-01',
            'date_derniere_promotion' => ($y - 2) . '-01-01',
            'grade_actuel' => 'Adjudant-Chef major',
            'statut' => 'actif',
        ]);
        $acmSlt->certificats()->attach($ba2->id);

        // 9. Adjudant-Chef major avec BA2 + 2 ans grade mais < 15 ans service -> NON éligible
        $acmMoins15 = Militaire::create([
            'matricule' => 'ACM-14ANS',
            'nom' => 'ACM2',
            'prenom' => 'India',
            'date_naissance' => ($y - 48) . '-01-01',
            'date_entree_service' => ($y - 14) . '-01-01',
            'date_derniere_promotion' => ($y - 2) . '-01-01',
            'grade_actuel' => 'Adjudant-Chef major',
            'statut' => 'actif',
        ]);
        $acmMoins15->certificats()->attach($ba2->id);

        // A. Vérifier EligibiliteController
        $eligData = app(EligibiliteController::class)->getAllComputedData();
        $promoByMatricule = collect($eligData['promotions'])->keyBy(fn ($item) => $item['militaire']['matricule']);

        $this->assertSame('Caporal', $promoByMatricule->get('S2-OK')['grade_cible'] ?? null);
        $this->assertSame('Sergent', $promoByMatricule->get('CPL-SGT')['grade_cible'] ?? null);
        $this->assertNull($promoByMatricule->get('CPL-AGE47'));
        $this->assertSame('Caporal-chef', $promoByMatricule->get('CPL-CHEF')['grade_cible'] ?? null);
        $this->assertSame('Adjudant-Chef major', $promoByMatricule->get('ADC-MAJ')['grade_cible'] ?? null);
        $this->assertNull($promoByMatricule->get('ADC-2ANS'));
        $this->assertSame('Sous-lieutenant', $promoByMatricule->get('ADC-SLT')['grade_cible'] ?? null);
        $this->assertSame('Sous-lieutenant', $promoByMatricule->get('ACM-SLT')['grade_cible'] ?? null);
        $this->assertNull($promoByMatricule->get('ACM-14ANS'));

        // Formations: CPL-SGT qui a CAT2 ne doit recevoir ni CAT1 ni CAT2
        $formsCplSgt = collect($eligData['formations'])
            ->filter(fn ($f) => $f['militaire']['matricule'] === 'CPL-SGT')
            ->pluck('formation')
            ->all();
        $this->assertSame([], $formsCplSgt);

        // B. Vérifier AvancementController (ADC-SLT et ACM-SLT restent dans l'onglet Sous-Officiers)
        $candidates = collect(app(AvancementController::class)->buildCandidatesList($y))->keyBy('matricule');
        $this->assertSame('sous_officier', $candidates->get('ADC-SLT')['categorie_personnel'] ?? null);
        $this->assertSame('Sous-lieutenant', $candidates->get('ADC-SLT')['grade_cible'] ?? null);
        $this->assertSame('sous_officier', $candidates->get('ACM-SLT')['categorie_personnel'] ?? null);
        $this->assertSame('Sous-lieutenant', $candidates->get('ACM-SLT')['grade_cible'] ?? null);
        $this->assertSame('Adjudant-Chef major', $candidates->get('ADC-MAJ')['grade_cible'] ?? null);

        // C. Vérifier DashboardController (proposablesN)
        $dashPropN = collect(app(DashboardController::class)->getProposablesBoth()['proposablesN']['data'] ?? [])->keyBy('matricule');
        $this->assertSame('Caporal', $dashPropN->get('S2-OK')['grade_cible'] ?? null);
        $this->assertSame('Sergent', $dashPropN->get('CPL-SGT')['grade_cible'] ?? null);
        $this->assertSame('Adjudant-Chef major', $dashPropN->get('ADC-MAJ')['grade_cible'] ?? null);
        $this->assertSame('Sous-lieutenant', $dashPropN->get('ADC-SLT')['grade_cible'] ?? null);
        $this->assertSame('Sous-lieutenant', $dashPropN->get('ACM-SLT')['grade_cible'] ?? null);
        $this->assertNull($dashPropN->get('ACM-14ANS'));

        // D. Vérifier MilitaireController::verifierAlertes()
        $milCtrl = app(MilitaireController::class);
        foreach ([$s2, $cplSgt, $adcMajor, $adcSlt, $acmSlt, $acmMoins15] as $mil) {
            $milCtrl->verifierAlertes($mil);
        }

        $this->assertDatabaseHas('alertes', ['militaire_id' => $s2->id, 'type_alerte' => 'promotion']);
        $this->assertStringContainsString('Promotion à Caporal', Alerte::where('militaire_id', $s2->id)->where('type_alerte', 'promotion')->value('message'));
        $this->assertStringContainsString('Promotion à Adjudant-Chef major', Alerte::where('militaire_id', $adcMajor->id)->where('type_alerte', 'promotion')->value('message'));
        $this->assertStringContainsString('Promotion à Sous-lieutenant', Alerte::where('militaire_id', $acmSlt->id)->where('type_alerte', 'promotion')->value('message'));
        $this->assertDatabaseMissing('alertes', ['militaire_id' => $acmMoins15->id, 'type_alerte' => 'promotion']);
    }

    public function test_retraite_au_31_decembre_bascule_a_lannee_suivante(): void
    {
        Carbon::setTestNow(Carbon::create(2027, 1, 1, 12, 0, 0));

        try {
            // Soldat 2 -> limite 50 ans.
            // Né le 1977-12-31 -> limite atteinte le 2027-12-31 -> départ effectif le 2028-01-01 (année 2028, pas 2027)
            $mil2028 = Militaire::create([
                'matricule' => 'RET-DEC31-2028',
                'nom' => 'TEST',
                'prenom' => 'Dec2027',
                'date_naissance' => '1977-12-31',
                'date_entree_service' => '2000-01-01',
                'grade_actuel' => 'Soldat 2',
                'statut' => 'actif',
            ]);

            // Né le 1976-12-31 -> limite le 2026-12-31 -> départ effectif le 2027-01-01 (déjà échu au 01/01/2027)
            $mil2027 = Militaire::create([
                'matricule' => 'RET-DEC31-2027',
                'nom' => 'TEST',
                'prenom' => 'Dec2026',
                'date_naissance' => '1976-12-31',
                'date_entree_service' => '2000-01-01',
                'grade_actuel' => 'Soldat 2',
                'statut' => 'actif',
            ]);

            $this->assertSame('2028-01-01', $mil2028->calculerDateRetraite()?->format('Y-m-d'));
            $this->assertFalse($mil2028->estRetraiteDepassee());

            $this->assertSame('2027-01-01', $mil2027->calculerDateRetraite()?->format('Y-m-d'));
            $this->assertTrue($mil2027->estRetraiteDepassee());

            $retraites = app(DashboardController::class)->getRetraitesBoth();
            $matriculesN = collect($retraites['retraitesN']['data'] ?? [])->pluck('matricule')->all();
            $matriculesN1 = collect($retraites['retraitesN1']['data'] ?? [])->pluck('matricule')->all();

            $this->assertContains('RET-DEC31-2027', $matriculesN);
            $this->assertNotContains('RET-DEC31-2028', $matriculesN);
            $this->assertContains('RET-DEC31-2028', $matriculesN1);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_second_critere_sans_diplome_uniquement_dans_avancement_trie_par_age(): void
    {
        $cat1 = Certificat::create(['nom_certificat' => 'CAT1', 'niveau_certificat' => 'CAT1']);
        $cat2 = Certificat::create(['nom_certificat' => 'CAT2', 'niveau_certificat' => 'CAT2']);
        $ba2 = Certificat::create(['nom_certificat' => 'BA2', 'niveau_certificat' => 'BA2']);
        $y = Carbon::now()->year;

        // 1. Adjudant-Chef plus jeune (46 ans) mais AVEC BA2 -> doit passer rang 1 (statutaire)
        $adcAvecBa2 = Militaire::create([
            'matricule' => 'ADC-AVEC-BA2',
            'nom' => 'DIALLO',
            'prenom' => 'JeuneDiplome',
            'date_naissance' => ($y - 46) . '-05-10',
            'date_entree_service' => ($y - 20) . '-01-01',
            'date_derniere_promotion' => ($y - 3) . '-01-01',
            'grade_actuel' => 'Adjudant-Chef',
            'statut' => 'actif',
        ]);
        $adcAvecBa2->certificats()->attach($ba2->id);

        // 2. Adjudant-Chef SANS BA2 plus âgé (51 ans) -> rang 2 (2e critère, devant le 47 ans même si promo plus récente)
        Militaire::create([
            'matricule' => 'ADC-SANS-51',
            'nom' => 'KONE',
            'prenom' => 'Age51',
            'date_naissance' => ($y - 51) . '-02-15',
            'date_entree_service' => ($y - 22) . '-01-01',
            'date_derniere_promotion' => ($y - 3) . '-01-01',
            'grade_actuel' => 'Adjudant-Chef',
            'statut' => 'actif',
        ]);

        // 3. Adjudant-Chef SANS BA2 moins âgé (47 ans) avec promo plus ancienne -> rang 3 (car tri âge d'abord)
        Militaire::create([
            'matricule' => 'ADC-SANS-47',
            'nom' => 'TRAORE',
            'prenom' => 'Age47',
            'date_naissance' => ($y - 47) . '-02-15',
            'date_entree_service' => ($y - 25) . '-01-01',
            'date_derniere_promotion' => ($y - 6) . '-01-01',
            'grade_actuel' => 'Adjudant-Chef',
            'statut' => 'actif',
        ]);

        // 4. Sergent SANS BA1 avec < 3 ans de grade -> NE doit PAS apparaître (conditions intactes)
        Militaire::create([
            'matricule' => 'SGT-SANS-1AN',
            'nom' => 'SOW',
            'prenom' => 'UnAn',
            'date_naissance' => ($y - 38) . '-01-01',
            'date_entree_service' => ($y - 10) . '-01-01',
            'date_derniere_promotion' => ($y - 1) . '-01-01',
            'grade_actuel' => 'Sergent',
            'statut' => 'actif',
        ]);

        // 5. Caporal / Soldat 1 / Soldat 2 -> exclus de /avancements mais conservés dans /eligibilites
        $cplElig = Militaire::create([
            'matricule' => 'CPL-EXCLU-AVANC',
            'nom' => 'SIDIBE',
            'prenom' => 'CaporalElig',
            'date_naissance' => ($y - 32) . '-03-10',
            'date_entree_service' => ($y - 8) . '-01-01',
            'date_derniere_promotion' => ($y - 3) . '-01-01',
            'grade_actuel' => 'Caporal',
            'statut' => 'actif',
        ]);
        $cplElig->certificats()->attach($cat2->id);

        $sdt1Elig = Militaire::create([
            'matricule' => 'SDT1-EXCLU-AVANC',
            'nom' => 'COULIBALY',
            'prenom' => 'Soldat1Elig',
            'date_naissance' => ($y - 29) . '-03-10',
            'date_entree_service' => ($y - 5) . '-01-01',
            'date_derniere_promotion' => ($y - 3) . '-01-01',
            'grade_actuel' => 'Soldat 1',
            'statut' => 'actif',
        ]);
        $sdt1Elig->certificats()->attach($cat1->id);

        // A. Avancements inclut diplômé en rang 1, puis sans diplôme triés par âge décroissant (sans Caporal/Soldats)
        $candidates = collect(app(AvancementController::class)->buildCandidatesList($y));
        $adcs = $candidates->where('grade_actuel', 'Adjudant-Chef')->values();

        $this->assertSame(['ADC-AVEC-BA2', 'ADC-SANS-51', 'ADC-SANS-47'], $adcs->pluck('matricule')->all());
        $this->assertSame([1, 2, 3], $adcs->pluck('rang')->all());
        $this->assertTrue($adcs[0]['diplome_requis_valide']);
        $this->assertFalse($adcs[1]['diplome_requis_valide']);
        $this->assertSame('BA2', $adcs[1]['diplome_manquant']);
        $this->assertFalse($adcs[2]['diplome_requis_valide']);
        $this->assertNull($candidates->firstWhere('matricule', 'SGT-SANS-1AN'));
        $this->assertNull($candidates->firstWhere('matricule', 'CPL-EXCLU-AVANC'));
        $this->assertNull($candidates->firstWhere('matricule', 'SDT1-EXCLU-AVANC'));

        // B. Éligibilités contient ADC-AVEC-BA2 + Caporal/Soldat 1, mais PAS les sans-diplôme du 2e critère
        $eligPromos = collect(app(EligibiliteController::class)->getAllComputedData()['promotions'])
            ->pluck('militaire.matricule')
            ->all();
        $this->assertContains('ADC-AVEC-BA2', $eligPromos);
        $this->assertContains('CPL-EXCLU-AVANC', $eligPromos);
        $this->assertContains('SDT1-EXCLU-AVANC', $eligPromos);
        $this->assertNotContains('ADC-SANS-51', $eligPromos);
        $this->assertNotContains('ADC-SANS-47', $eligPromos);
    }

    public function test_cia_et_be_valent_ba1_pour_formation_ba2_et_avancement(): void
    {
        $cia = Certificat::create(['nom_certificat' => 'CIA', 'niveau_certificat' => 'CIA']);
        $be = Certificat::create(['nom_certificat' => 'BE', 'niveau_certificat' => 'BE']);
        $y = Carbon::now()->year;

        // Adjudant avec CIA + BE (daté d'il y a 2 ans) + 3 ans de grade -> doit être proposé Adjudant-Chef et BA2 (pas BA1)
        $adj = Militaire::create([
            'matricule' => 'ADJ-CIA-BE',
            'nom' => 'KEITA',
            'prenom' => 'Moussa',
            'date_naissance' => ($y - 40) . '-04-10',
            'date_entree_service' => ($y - 16) . '-01-01',
            'date_derniere_promotion' => ($y - 3) . '-01-01',
            'grade_actuel' => 'Adjudant',
            'statut' => 'actif',
        ]);
        $adj->certificats()->attach([
            $cia->id => ['date_obtention' => ($y - 4) . '-01-01'],
            $be->id => ['date_obtention' => ($y - 2) . '-01-01'],
        ]);

        $eligData = app(EligibiliteController::class)->getAllComputedData();
        $promos = collect($eligData['promotions'])->where('militaire.matricule', 'ADJ-CIA-BE')->values();
        $forms = collect($eligData['formations'])->where('militaire.matricule', 'ADJ-CIA-BE')->pluck('formation')->all();

        $this->assertCount(1, $promos);
        $this->assertSame('Adjudant-Chef', $promos[0]['grade_cible']);
        $this->assertContains('BA2', $forms);
        $this->assertNotContains('BA1', $forms);
    }

    public function test_lieutenant_colonel_passe_colonel_a_deux_ans_et_date_promo_manquante_signalee(): void
    {
        $y = Carbon::now()->year;

        // LCL avec 2 ans d'ancienneté de grade -> éligible Colonel dès N = promo + 2 ans
        Militaire::create([
            'matricule' => 'LCL-2ANS',
            'nom' => 'SANGARE',
            'prenom' => 'Oumar',
            'date_naissance' => ($y - 48) . '-05-10',
            'date_entree_service' => ($y - 20) . '-01-01',
            'date_derniere_promotion' => ($y - 2) . '-01-01',
            'grade_actuel' => 'Lieutenant-colonel',
            'statut' => 'actif',
        ]);

        // LCL sans date_derniere_promotion (NULL) -> repli date_entree_service + alerte date_promo_manquante
        Militaire::create([
            'matricule' => 'LCL-SANS-PROMO',
            'nom' => 'DEMBELE',
            'prenom' => 'Ibrahima',
            'date_naissance' => ($y - 46) . '-05-10',
            'date_entree_service' => ($y - 16) . '-01-01',
            'date_derniere_promotion' => null,
            'grade_actuel' => 'Lieutenant-colonel',
            'statut' => 'actif',
        ]);

        $eligPromos = collect(app(EligibiliteController::class)->getAllComputedData()['promotions']);
        $e2ans = $eligPromos->firstWhere('militaire.matricule', 'LCL-2ANS');
        $eNull = $eligPromos->firstWhere('militaire.matricule', 'LCL-SANS-PROMO');

        $this->assertNotNull($e2ans);
        $this->assertSame('Colonel', $e2ans['grade_cible']);
        $this->assertFalse($e2ans['date_promo_manquante'] ?? false);

        $this->assertNotNull($eNull);
        $this->assertTrue($eNull['date_promo_manquante']);
        $this->assertStringContainsString('Date dernière promo manquante', $eNull['message']);

        $candidates = collect(app(AvancementController::class)->buildCandidatesList($y));
        $c2ans = $candidates->firstWhere('matricule', 'LCL-2ANS');
        $cNull = $candidates->firstWhere('matricule', 'LCL-SANS-PROMO');

        $this->assertNotNull($c2ans);
        $this->assertSame('Colonel', $c2ans['grade_cible']);
        $this->assertFalse($c2ans['date_promo_manquante']);

        $this->assertNotNull($cNull);
        $this->assertTrue($cNull['date_promo_manquante']);
        $this->assertStringContainsString('Date dernière promo manquante', $cNull['message_eligibilite']);
    }
}
