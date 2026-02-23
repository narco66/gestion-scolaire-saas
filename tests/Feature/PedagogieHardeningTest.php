<?php

use App\Models\AcademicPeriod;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\EmploiDuTemps;
use App\Models\Enseignant;
use App\Models\Famille;
use App\Models\Salle;
use App\Models\SchoolYear;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function pedagogieAdminUser(Tenant $tenant): User
{
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    return $user;
}

function pedagogieFamille(Tenant $tenant): Famille
{
    return Famille::factory()->create(['tenant_id' => $tenant->id]);
}

function pedagogieEleve(Tenant $tenant): Eleve
{
    $classe = Classe::factory()->create(['tenant_id' => $tenant->id]);
    $famille = pedagogieFamille($tenant);

    return Eleve::factory()->create([
        'tenant_id' => $tenant->id,
        'classe_id' => $classe->id,
        'famille_id' => $famille->id,
    ]);
}

function pedagogieClosedPeriod(Tenant $tenant): AcademicPeriod
{
    $year = SchoolYear::create([
        'tenant_id' => $tenant->id,
        'name' => '2026-2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-07-15',
        'is_active' => true,
    ]);

    return AcademicPeriod::create([
        'tenant_id' => $tenant->id,
        'school_year_id' => $year->id,
        'name' => 'Trimestre 1',
        'type' => 'trimester',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-20',
        'is_closed' => true,
    ]);
}

test('evaluation creation rejects foreign tenant student id', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $user = pedagogieAdminUser($tenantA);
    $eleveB = pedagogieEleve($tenantB);

    $response = $this->actingAs($user)->postJson('/evaluations', [
        'eleve_id' => $eleveB->id,
        'academic_period_id' => null,
        'matiere' => 'Maths',
        'note' => 12,
        'type' => 'Devoir',
        'date' => '2026-10-02',
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors(['eleve_id']);

    $this->assertDatabaseCount('evaluations', 0);
});

test('absence creation rejects foreign tenant student id', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $user = pedagogieAdminUser($tenantA);
    $eleveB = pedagogieEleve($tenantB);

    $response = $this->actingAs($user)->postJson('/absences', [
        'eleve_id' => $eleveB->id,
        'date' => '2026-10-05',
        'duree' => 1,
        'justifie' => false,
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors(['eleve_id']);

    $this->assertDatabaseCount('absences', 0);
});

test('bulletin cannot be created in closed academic period', function () {
    $tenant = Tenant::factory()->create();
    $user = pedagogieAdminUser($tenant);
    $eleve = pedagogieEleve($tenant);
    $closedPeriod = pedagogieClosedPeriod($tenant);

    $response = $this->actingAs($user)->postJson('/bulletins', [
        'eleve_id' => $eleve->id,
        'academic_period_id' => $closedPeriod->id,
        'periode' => 'Trimestre 1',
        'moyenne' => 13.5,
        'appreciations' => 'Correct',
        'signature' => 'Direction',
    ]);

    $response->assertStatus(422)->assertJson([
        'message' => 'La periode academique est cloturee.',
    ]);

    $this->assertDatabaseCount('bulletins', 0);
});

test('emploi du temps creation rejects overlapping slot for same class teacher or room', function () {
    $tenant = Tenant::factory()->create();
    $user = pedagogieAdminUser($tenant);

    $classe = Classe::factory()->create(['tenant_id' => $tenant->id]);
    $enseignant = Enseignant::factory()->create(['tenant_id' => $tenant->id]);
    $salle = Salle::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Salle A1',
        'capacite' => 30,
        'type' => 'Classe',
        'equipements' => ['Tableau'],
        'est_disponible' => true,
    ]);

    EmploiDuTemps::create([
        'tenant_id' => $tenant->id,
        'classe_id' => $classe->id,
        'enseignant_id' => $enseignant->id,
        'salle_id' => $salle->id,
        'jour' => 'Lundi',
        'heure_debut' => '08:00',
        'heure_fin' => '10:00',
        'creneau' => '08:00-10:00',
        'matiere' => 'Maths',
        'remarques' => null,
    ]);

    $response = $this->actingAs($user)->postJson('/emplois-du-temps', [
        'classe_id' => $classe->id,
        'enseignant_id' => $enseignant->id,
        'salle_id' => $salle->id,
        'jour' => 'Lundi',
        'heure_debut' => '09:00',
        'heure_fin' => '11:00',
        'creneau' => '09:00-11:00',
        'matiere' => 'Physique',
        'remarques' => null,
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors(['heure_debut']);

    $this->assertDatabaseCount('emplois_du_temps', 1);
});
