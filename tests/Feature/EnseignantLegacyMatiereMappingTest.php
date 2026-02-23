<?php

namespace Tests\Feature;

use App\Models\Enseignant;
use App\Models\Matiere;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EnseignantLegacyMatiereMappingTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_matiere_text_is_mapped_to_pivot_on_update_when_no_matieres_are_submitted(): void
    {
        $tenant = Tenant::create([
            'nom' => 'Ecole Pivot',
            'domaine' => 'ecole-pivot.local',
            'actif' => true,
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'enseignant-pivot@test.local',
        ]);

        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        $matiere = Matiere::create([
            'tenant_id' => $tenant->id,
            'nom' => 'Mathematiques',
            'code' => 'MATH',
            'description' => 'Maths',
            'coefficient' => 4,
        ]);

        $enseignant = Enseignant::create([
            'tenant_id' => $tenant->id,
            'nom' => 'Ngoma',
            'prenom' => 'Paul',
            'email' => 'ngoma@example.test',
            'telephone' => '000000',
            'matiere' => 'Mathematiques', // legacy texte
            'qualification' => 'Licence',
            'specialisation' => 'Sciences',
            'utilisateur_id' => null,
            'heures_sup' => 0,
        ]);

        $this->assertDatabaseCount('enseignant_matiere', 0);

        $this->actingAs($user)
            ->put(route('enseignants.update', $enseignant), [
                'nom' => 'Ngoma',
                'prenom' => 'Paul',
                'email' => 'ngoma@example.test',
                'telephone' => '000000',
                'qualification' => 'Licence',
                'specialisation' => 'Sciences',
                'utilisateur_id' => null,
                'heures_sup' => 2,
                // pas de matieres[] envoye volontairement
                // fallback attendu via enseignants.matiere (legacy)
            ])
            ->assertRedirect(route('enseignants.index'));

        $enseignant->refresh();

        $this->assertDatabaseHas('enseignant_matiere', [
            'enseignant_id' => $enseignant->id,
            'matiere_id' => $matiere->id,
        ]);

        $this->assertTrue($enseignant->matieres()->whereKey($matiere->id)->exists());
    }
}

