<?php

namespace Tests\Feature;

use App\Models\Grade;
use App\Models\Militaire;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\UsesThrowawaySqlite;
use Tests\TestCase;

class MilitaireIndexFilterTest extends TestCase
{
    use UsesThrowawaySqlite;

    private User $admin;
    private Grade $gradeSergent;
    private Grade $gradeCapitaine;

    protected function setUp(): void
    {
        parent::setUp();

        // Schéma construit à la main : jamais dans la base configurée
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
            $table->uuid('uuid')->unique();
            $table->string('matricule')->unique();
            $table->string('numero_nina')->nullable();
            $table->string('nom');
            $table->string('prenom');
            $table->string('photo')->nullable();
            $table->date('date_naissance')->nullable();
            $table->date('date_entree_service')->nullable();
            $table->string('grade_actuel')->nullable();
            $table->foreignId('grade_id')->nullable();
            $table->string('categorie')->nullable();
            $table->string('type_personnel')->default('militaire');
            $table->date('date_derniere_promotion')->nullable();
            $table->string('specialite')->nullable();
            $table->string('position_actuelle')->nullable();
            $table->string('unite')->nullable();
            $table->string('region')->nullable();
            $table->string('fonction_passee')->nullable();
            $table->string('fonction_actuelle')->nullable();
            $table->string('telephone')->nullable();
            $table->string('sexe')->nullable();
            $table->string('groupe_sanguin')->nullable();
            $table->string('personne_a_contacter')->nullable();
            $table->string('telephone_personne_contacter')->nullable();
            $table->string('statut')->default('actif');
            $table->boolean('a_permis_conduire')->default(false);
            $table->boolean('antecedent_judiciaire')->default(false);
            $table->boolean('antecedent_disciplinaire')->default(false);
            $table->softDeletes();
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

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.local',
            'password' => bcrypt('password'),
            'role' => 2,
        ]);

        $this->gradeSergent = Grade::create([
            'nom_grade' => 'Sergent',
            'code_grade' => 'SGT',
            'type_grade' => 'sous-officier',
            'ordre' => 5,
            'retraite_obligatoire' => 53,
        ]);

        $this->gradeCapitaine = Grade::create([
            'nom_grade' => 'Capitaine',
            'code_grade' => 'CNE',
            'type_grade' => 'officier subalterne',
            'ordre' => 10,
            'retraite_obligatoire' => 55,
        ]);

        $anneeN = Carbon::now()->year;

        // 1. Sergent actif (retraite N)
        Militaire::create([
            'matricule' => 'MAT-001',
            'numero_nina' => '198012345678901',
            'nom' => 'DIALLO',
            'prenom' => 'Mamadou Lamine',
            'date_naissance' => ($anneeN - 53) . '-05-10',
            'grade_actuel' => 'Sergent',
            'grade_id' => $this->gradeSergent->id,
            'statut' => 'actif',
        ]);

        // 2. Sergent actif (retraite N+1)
        Militaire::create([
            'matricule' => 'MAT-002',
            'numero_nina' => '198112345678902',
            'nom' => 'TRAORE',
            'prenom' => 'Oumar',
            'date_naissance' => ($anneeN + 1 - 53) . '-06-15',
            'grade_actuel' => 'Sergent',
            'grade_id' => $this->gradeSergent->id,
            'statut' => 'actif',
        ]);

        // 3. Sergent retraité (retraite passée, ne compte ni en actifs ni en N si < N)
        Militaire::create([
            'matricule' => 'MAT-003',
            'nom' => 'KONE',
            'prenom' => 'Seydou',
            'date_naissance' => ($anneeN - 60) . '-01-01',
            'grade_actuel' => 'Sergent',
            'grade_id' => $this->gradeSergent->id,
            'statut' => 'retraité',
        ]);

        // 4. Capitaine actif (jeune)
        Militaire::create([
            'matricule' => 'MAT-004',
            'nom' => 'DIALLO',
            'prenom' => 'Awa',
            'date_naissance' => ($anneeN - 35) . '-03-20',
            'grade_actuel' => 'Capitaine',
            'grade_id' => $this->gradeCapitaine->id,
            'statut' => 'actif',
        ]);

        // 5. Capitaine déserteur & Capitaine décédé (pour vérifier le filtre statut)
        Militaire::create([
            'matricule' => 'MAT-005',
            'nom' => 'COULIBALY',
            'prenom' => 'Ibrahim',
            'date_naissance' => ($anneeN - 40) . '-04-12',
            'grade_actuel' => 'Capitaine',
            'grade_id' => $this->gradeCapitaine->id,
            'statut' => 'déserteur',
        ]);

        Militaire::create([
            'matricule' => 'MAT-006',
            'nom' => 'SISSOKO',
            'prenom' => 'Modibo',
            'date_naissance' => ($anneeN - 42) . '-07-08',
            'grade_actuel' => 'Capitaine',
            'grade_id' => $this->gradeCapitaine->id,
            'statut' => 'décédé',
        ]);
    }

    public function test_search_matches_prenom_nom_and_full_name_case_insensitively(): void
    {
        // Recherche par prénom seul en minuscules
        $this->actingAs($this->admin)
            ->get(route('militaires.index', ['search' => 'mamadou', 'statut' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('militaires/index')
                ->has('militaires.data', 1)
                ->where('militaires.data.0.matricule', 'MAT-001')
            );

        // Recherche par nom complet "Nom Prénom"
        $this->actingAs($this->admin)
            ->get(route('militaires.index', ['search' => 'diallo mamadou', 'statut' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('militaires.data', 1)
                ->where('militaires.data.0.matricule', 'MAT-001')
            );

        // Recherche par nom complet inversé "Prénom Nom" avec espaces multiples
        $this->actingAs($this->admin)
            ->get(route('militaires.index', ['search' => '  lamine   diallo  ', 'statut' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('militaires.data', 1)
                ->where('militaires.data.0.matricule', 'MAT-001')
            );

        // Recherche par NINA long (sans dépassement d'entier 32-bit)
        $this->actingAs($this->admin)
            ->get(route('militaires.index', ['search' => '198012345678901', 'statut' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('militaires.data', 1)
                ->where('militaires.data.0.matricule', 'MAT-001')
            );
    }

    public function test_stat_cards_update_dynamically_by_grade_and_search(): void
    {
        // Sans filtre : global (6 total, 4 actifs dont le déserteur, 1 retraite N, 1 retraite N+1)
        $this->actingAs($this->admin)
            ->get(route('militaires.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('statistiques.total', 6)
                ->where('statistiques.actifs', 4)
                ->where('statistiques.retraites_n', 1)
                ->where('statistiques.retraites_n1', 1)
            );

        // Filtre par grade Sergent : 3 total, 2 actifs, 1 retraite N, 1 retraite N+1
        $this->actingAs($this->admin)
            ->get(route('militaires.index', ['grade' => $this->gradeSergent->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('statistiques.total', 3)
                ->where('statistiques.actifs', 2)
                ->where('statistiques.retraites_n', 1)
                ->where('statistiques.retraites_n1', 1)
            );

        // Filtre par grade Capitaine : 3 total, 2 actifs (MAT-004 actif + MAT-005 déserteur), 0 retraite N, 0 retraite N+1
        $this->actingAs($this->admin)
            ->get(route('militaires.index', ['grade' => $this->gradeCapitaine->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('statistiques.total', 3)
                ->where('statistiques.actifs', 2)
                ->where('statistiques.retraites_n', 0)
                ->where('statistiques.retraites_n1', 0)
            );

        // Filtre combiné recherche "diallo" + grade Capitaine : 1 total, 1 actif
        $this->actingAs($this->admin)
            ->get(route('militaires.index', ['search' => 'diallo', 'grade' => $this->gradeCapitaine->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('statistiques.total', 1)
                ->where('statistiques.actifs', 1)
                ->where('statistiques.retraites_n', 0)
                ->where('statistiques.retraites_n1', 0)
            );
    }

    public function test_deserteur_statut_filter_does_not_match_decede(): void
    {
        $this->actingAs($this->admin)
            ->get(route('militaires.index', ['statut' => 'déserteur']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('militaires.data', 1)
                ->where('militaires.data.0.matricule', 'MAT-005')
            );
    }
}
