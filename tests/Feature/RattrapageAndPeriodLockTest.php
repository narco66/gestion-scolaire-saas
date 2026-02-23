<?php

use App\Models\AcademicPeriod;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Evaluation;
use App\Models\Famille;
use App\Models\Matiere;
use App\Models\SchoolYear;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('rattrapage is considered in weighted average calculation', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');
    $classe = Classe::factory()->create(['tenant_id' => $tenant->id]);
    $famille = Famille::factory()->create(['tenant_id' => $tenant->id]);

    $year = SchoolYear::create([
        'tenant_id' => $tenant->id,
        'name' => '2026-2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-07-15',
        'is_active' => true,
    ]);

    $period = AcademicPeriod::create([
        'tenant_id' => $tenant->id,
        'school_year_id' => $year->id,
        'name' => 'Trimestre 1',
        'type' => 'trimester',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-20',
        'is_closed' => false,
    ]);

    $eleve = Eleve::factory()->create([
        'tenant_id' => $tenant->id,
        'famille_id' => $famille->id,
        'classe_id' => $classe->id,
    ]);

    Matiere::create(['tenant_id' => $tenant->id, 'nom' => 'Maths', 'coefficient' => 1]);

    Evaluation::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'matiere' => 'Maths',
        'type' => 'Devoir',
        'note' => 8,
        'date' => '2026-10-01',
    ]);

    Evaluation::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'matiere' => 'Maths',
        'type' => 'Rattrapage',
        'note' => 14,
        'date' => '2026-10-15',
    ]);

    $response = $this->actingAs($user)->post('/bulletins', [
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'periode' => 'Trimestre 1',
        'moyenne' => null,
    ]);

    $response->assertRedirect('/bulletins');
    $this->assertDatabaseHas('bulletins', [
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'moyenne' => 14,
    ]);
});

test('cannot create evaluation in closed academic period', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');
    $classe = Classe::factory()->create(['tenant_id' => $tenant->id]);
    $famille = Famille::factory()->create(['tenant_id' => $tenant->id]);

    $year = SchoolYear::create([
        'tenant_id' => $tenant->id,
        'name' => '2026-2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-07-15',
        'is_active' => true,
    ]);

    $closedPeriod = AcademicPeriod::create([
        'tenant_id' => $tenant->id,
        'school_year_id' => $year->id,
        'name' => 'Trimestre 1',
        'type' => 'trimester',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-20',
        'is_closed' => true,
    ]);

    $eleve = Eleve::factory()->create([
        'tenant_id' => $tenant->id,
        'famille_id' => $famille->id,
        'classe_id' => $classe->id,
    ]);

    $response = $this->actingAs($user)->post('/evaluations', [
        'eleve_id' => $eleve->id,
        'academic_period_id' => $closedPeriod->id,
        'matiere' => 'Maths',
        'type' => 'Devoir',
        'note' => 12,
        'date' => '2026-11-01',
    ]);

    $response->assertSessionHasErrors('academic_period_id');
    $this->assertDatabaseCount('evaluations', 0);
});
