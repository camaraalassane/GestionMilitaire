<?php

namespace Tests\Feature;

use App\Models\Grade;
use App\Models\Militaire;
use App\Models\User;
use App\Support\Distinctions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Diplômes (nom, date d'obtention, école) et médailles (nom, date d'obtention, lieu).
 */
class DistinctionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_values_stay_readable(): void
    {
        $this->assertSame(
            [['nom' => 'Licence', 'date_obtention' => null, 'ecole' => ''], ['nom' => 'Master', 'date_obtention' => null, 'ecole' => '']],
            Distinctions::parse('["Licence"," Master ",""]', 'ecole')
        );
        $this->assertSame('Baccalauréat', Distinctions::format('Baccalauréat', 'ecole'));
        $this->assertSame([], Distinctions::parse(null, 'lieu'));
    }

    public function test_format_shows_date_and_place(): void
    {
        $json = json_encode([
            ['nom' => 'Médaille du Mérite', 'date_obtention' => '2020-03-12', 'lieu' => 'Bamako'],
            ['nom' => 'Croix de la Valeur', 'date_obtention' => null, 'lieu' => ''],
        ]);

        $this->assertSame(
            '1. Médaille du Mérite (12/03/2020, Bamako) ; 2. Croix de la Valeur',
            Distinctions::format($json, Distinctions::LIEU_DECORATION, true)
        );
    }

    public function test_update_saves_date_and_school_and_place(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 2])->save();
        Grade::create([
            'nom_grade' => 'Sergent', 'code_grade' => 'SGT', 'ordre' => 5,
            'type_grade' => 'sous-officier', 'retraite_obligatoire' => 53,
        ]);
        $militaire = Militaire::create([
            'matricule' => 'DIP-001', 'nom' => 'TEST', 'prenom' => 'Diplome',
            'date_naissance' => now()->subYears(30)->format('Y-m-d'),
            'date_entree_service' => now()->subYears(6)->format('Y-m-d'),
            'grade_actuel' => 'Sergent', 'statut' => 'actif',
        ]);

        $this->actingAs($admin)->put("/militaires/{$militaire->uuid}", [
            'matricule' => 'DIP-001', 'nom' => 'TEST', 'prenom' => 'Diplome',
            'grade_actuel' => 'Sergent', 'statut' => 'actif',
            'diplomes_academiques' => json_encode([
                ['nom' => ' Licence en Droit ', 'date_obtention' => '2015-07-01', 'ecole' => 'Université de Bamako'],
                ['nom' => '', 'date_obtention' => '2016-01-01', 'ecole' => 'ignoré'],
            ]),
            'decorations' => json_encode([
                ['nom' => 'Médaille du Mérite', 'date_obtention' => '2020-03-12', 'lieu' => 'Kati'],
            ]),
        ])->assertSessionHasNoErrors();

        $militaire->refresh();
        $this->assertSame(
            [['nom' => 'Licence en Droit', 'date_obtention' => '2015-07-01', 'ecole' => 'Université de Bamako']],
            json_decode($militaire->diplomes_academiques, true)
        );
        $this->assertSame(
            [['nom' => 'Médaille du Mérite', 'date_obtention' => '2020-03-12', 'lieu' => 'Kati']],
            json_decode($militaire->decorations, true)
        );
    }
}
