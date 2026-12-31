<?php

namespace Tests\Feature;

use App\Models\Grade;
use App\Models\Militaire;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\UsesThrowawaySqlite;
use Tests\TestCase;

class DashboardSectionSortTest extends TestCase
{
    use UsesThrowawaySqlite;

    private User $admin;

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
            $table->uuid('uuid')->nullable();
            $table->string('matricule')->unique();
            $table->string('nom');
            $table->string('prenom');
            $table->date('date_naissance')->nullable();
            $table->date('date_entree_service')->nullable();
            $table->string('grade_actuel')->nullable();
            $table->foreignId('grade_id')->nullable();
            $table->string('categorie')->nullable();
            $table->string('type_personnel')->default('militaire');
            $table->date('date_derniere_promotion')->nullable();
            $table->string('statut')->default('actif');
            $table->boolean('antecedent_judiciaire')->default(false);
            $table->boolean('antecedent_disciplinaire')->default(false);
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

        $this->admin = User::create([
            'name' => 'Admin Dashboard',
            'email' => 'admin-dash@test.local',
            'password' => bcrypt('password'),
            'role' => 2,
        ]);

        $acm = Grade::create(['nom_grade' => 'Adjudant-Chef major', 'code_grade' => 'ACM', 'type_grade' => 'sous-officier', 'ordre' => 10, 'retraite_obligatoire' => 58]);
        $cne = Grade::create(['nom_grade' => 'Capitaine', 'code_grade' => 'CNE', 'type_grade' => 'officier subalterne', 'ordre' => 14, 'retraite_obligatoire' => 60]);
        $cdt = Grade::create(['nom_grade' => 'Commandant', 'code_grade' => 'CDT', 'type_grade' => 'officier supérieur', 'ordre' => 15, 'retraite_obligatoire' => 62]);
        $lcl = Grade::create(['nom_grade' => 'Lieutenant-colonel', 'code_grade' => 'LCL', 'type_grade' => 'officier supérieur', 'ordre' => 16, 'retraite_obligatoire' => 62]);
        $clm = Grade::create(['nom_grade' => 'Colonel-Major', 'code_grade' => 'CLM', 'type_grade' => 'officier supérieur', 'ordre' => 18, 'retraite_obligatoire' => 62]);

        $anneeN = Carbon::now()->year;

        // Dates volontairement inversées par rapport au grade pour vérifier le tri hiérarchique
        Militaire::create([
            'matricule' => '26619',
            'nom' => 'OUATTARA',
            'prenom' => 'Boubacar',
            'date_naissance' => ($anneeN - 58) . '-01-20',
            'date_entree_service' => ($anneeN - 25) . '-01-01',
            'date_derniere_promotion' => ($anneeN - 4) . '-01-01',
            'grade_actuel' => $acm->nom_grade,
            'grade_id' => $acm->id,
            'statut' => 'actif',
        ]);

        Militaire::create([
            'matricule' => '26805',
            'nom' => 'TRAORE',
            'prenom' => 'Mohamed',
            'date_naissance' => ($anneeN - 62) . '-03-02',
            'date_entree_service' => ($anneeN - 25) . '-01-01',
            'date_derniere_promotion' => ($anneeN - 4) . '-01-01',
            'grade_actuel' => $cdt->nom_grade,
            'grade_id' => $cdt->id,
            'statut' => 'actif',
        ]);

        Militaire::create([
            'matricule' => '25645',
            'nom' => 'SAMAKE',
            'prenom' => 'Abdoulaye',
            'date_naissance' => ($anneeN - 62) . '-10-04',
            'date_entree_service' => ($anneeN - 25) . '-01-01',
            'date_derniere_promotion' => ($anneeN - 4) . '-01-01',
            'grade_actuel' => $lcl->nom_grade,
            'grade_id' => $lcl->id,
            'statut' => 'actif',
        ]);

        Militaire::create([
            'matricule' => '25427',
            'nom' => 'BAMBANA',
            'prenom' => 'Sékou',
            'date_naissance' => ($anneeN - 60) . '-10-12',
            'date_entree_service' => ($anneeN - 25) . '-01-01',
            'date_derniere_promotion' => ($anneeN - 4) . '-01-01',
            'grade_actuel' => $cne->nom_grade,
            'grade_id' => $cne->id,
            'statut' => 'actif',
        ]);

        Militaire::create([
            'matricule' => '26125',
            'nom' => 'SISSOKO',
            'prenom' => 'Moussa',
            'date_naissance' => ($anneeN - 62) . '-12-31',
            'date_entree_service' => ($anneeN - 25) . '-01-01',
            'date_derniere_promotion' => ($anneeN - 4) . '-01-01',
            'grade_actuel' => $clm->nom_grade,
            'grade_id' => $clm->id,
            'statut' => 'actif',
        ]);
    }

    public function test_retraites_n_and_proposables_n_are_sorted_from_superior_to_inferior_grade(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('dashboard.section', ['section' => 'retraitesN']))
            ->assertOk()
            ->assertJsonPath('sortField', 'grade_ordre')
            ->assertJsonPath('sortOrder', -1);

        $gradesRetraites = array_column($response->json('data'), 'grade_actuel');
        $this->assertSame([
            'Colonel-Major',
            'Lieutenant-colonel',
            'Commandant',
            'Capitaine',
            'Adjudant-Chef major',
        ], $gradesRetraites);

        $propResponse = $this->actingAs($this->admin)
            ->getJson(route('dashboard.section', ['section' => 'proposablesN']))
            ->assertOk()
            ->assertJsonPath('sortField', 'grade_ordre')
            ->assertJsonPath('sortOrder', -1);

        $gradesProposables = array_column($propResponse->json('data'), 'grade_actuel');
        $this->assertSame([
            'Lieutenant-colonel',
            'Commandant',
            'Capitaine',
        ], $gradesProposables);
    }
}
