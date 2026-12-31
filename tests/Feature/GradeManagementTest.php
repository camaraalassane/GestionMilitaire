<?php

namespace Tests\Feature;

use App\Models\Grade;
use App\Models\Militaire;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\UsesThrowawaySqlite;
use Tests\TestCase;

class GradeManagementTest extends TestCase
{
    use UsesThrowawaySqlite;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useThrowawaySqlite();
        $this->artisan('migrate:fresh');
        $this->actingAs(User::factory()->create(['role' => 1]));
    }

    public function test_liste_des_grades_triee_du_plus_grand_au_moins_et_recherche_insensible_a_la_casse(): void
    {
        Grade::create([
            'code_grade' => 'Sdt2', 'nom_grade' => 'Soldat 2',
            'type_grade' => 'militaire du rang', 'ordre' => 1, 'retraite_obligatoire' => 50,
            'description' => 'Premier rang',
        ]);
        Grade::create([
            'code_grade' => 'GAR', 'nom_grade' => "Général d'armée",
            'type_grade' => 'officier général', 'ordre' => 22, 'retraite_obligatoire' => 65,
            'description' => 'Plus haut grade',
        ]);

        $this->get(route('grades.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('grades.data.0.code_grade', 'GAR')
                ->where('grades.data.0.description', 'Plus haut grade')
                ->where('grades.data.0.retraite_obligatoire', 65)
                ->where('grades.data.1.code_grade', 'Sdt2')
            );

        $this->get(route('grades.index', ['search' => 'soldat 2']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('grades.data', 1)
                ->where('grades.data.0.code_grade', 'Sdt2')
            );
    }

    public function test_mise_a_jour_grade_propage_nom_et_enregistre_age_retraite(): void
    {
        $grade = Grade::create([
            'code_grade' => 'EOA', 'nom_grade' => "Eleve Officier d'Active",
            'type_grade' => 'officier subalterne', 'ordre' => 11,
        ]);

        $militaire = Militaire::create([
            'matricule' => 'EOA-01', 'nom' => 'Diallo', 'prenom' => 'Moussa',
            'statut' => 'actif', 'grade_id' => $grade->id, 'grade_actuel' => $grade->nom_grade,
        ]);

        $this->put(route('grades.update', $grade), [
            'code_grade' => 'EOA',
            'nom_grade' => "Élève Officier d'Active",
            'type_grade' => 'officier subalterne',
            'ordre' => 11,
            'retraite_obligatoire' => 60,
            'description' => 'Formation officier',
        ])->assertRedirect(route('grades.index'));

        $this->assertSame(60, $grade->fresh()->retraite_obligatoire);
        $this->assertSame('Formation officier', $grade->fresh()->description);
        $this->assertSame("Élève Officier d'Active", $militaire->fresh()->grade_actuel);
    }

    public function test_correspondance_retraite_priorise_le_libelle_le_plus_long(): void
    {
        Grade::clearCache();
        Grade::create([
            'code_grade' => 'COL', 'nom_grade' => 'Colonel',
            'type_grade' => 'officier supérieur', 'ordre' => 17, 'retraite_obligatoire' => 63,
        ]);
        Grade::create([
            'code_grade' => 'LCL', 'nom_grade' => 'Lieutenant-colonel',
            'type_grade' => 'officier supérieur', 'ordre' => 16, 'retraite_obligatoire' => 61,
        ]);
        Grade::clearCache();

        $this->assertSame(61, Grade::getRetraiteForGrade('Lieutenant-colonel stagiaire'));
        $this->assertSame(63, Grade::getRetraiteForGrade('Colonel'));
    }
}
