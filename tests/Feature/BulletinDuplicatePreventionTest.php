<?php

use App\Models\AcademicPeriod;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Famille;
use App\Models\SchoolYear;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function bulletinAdmin(Tenant $tenant): User
{
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    return $user;
}

function bulletinStudent(Tenant $tenant): Eleve
{
    $classe = Classe::factory()->create(['tenant_id' => $tenant->id]);
    $famille = Famille::factory()->create(['tenant_id' => $tenant->id]);

    return Eleve::factory()->create([
        'tenant_id' => $tenant->id,
        'classe_id' => $classe->id,
        'famille_id' => $famille->id,
    ]);
}

function bulletinPeriod(Tenant $tenant, string $name = 'Trimestre 1'): AcademicPeriod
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
        'name' => $name,
        'type' => 'trimester',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-20',
        'is_closed' => false,
    ]);
}

test('bulletin store rejects duplicate student and academic period', function () {
    $tenant = Tenant::factory()->create();
    $user = bulletinAdmin($tenant);
    $eleve = bulletinStudent($tenant);
    $period = bulletinPeriod($tenant);

    Bulletin::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'periode' => $period->name,
        'moyenne' => 12.5,
    ]);

    $response = $this->actingAs($user)->postJson('/bulletins', [
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'periode' => $period->name,
        'moyenne' => 13.0,
        'appreciations' => 'Bien',
        'signature' => 'Direction',
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors(['academic_period_id']);
    $this->assertDatabaseCount('bulletins', 1);
});

test('bulletin update rejects duplicate student and academic period', function () {
    $tenant = Tenant::factory()->create();
    $user = bulletinAdmin($tenant);
    $eleve = bulletinStudent($tenant);
    $period1 = bulletinPeriod($tenant, 'Trimestre 1');
    $period2 = AcademicPeriod::create([
        'tenant_id' => $tenant->id,
        'school_year_id' => $period1->school_year_id,
        'name' => 'Trimestre 2',
        'type' => 'trimester',
        'start_date' => '2027-01-01',
        'end_date' => '2027-03-31',
        'is_closed' => false,
    ]);

    $bulletinA = Bulletin::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period1->id,
        'periode' => $period1->name,
        'moyenne' => 11.0,
    ]);

    $bulletinB = Bulletin::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period2->id,
        'periode' => $period2->name,
        'moyenne' => 14.0,
    ]);

    $response = $this->actingAs($user)->putJson(route('bulletins.update', $bulletinB), [
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period1->id,
        'periode' => $period1->name,
        'moyenne' => 15.0,
        'appreciations' => 'Tres bien',
        'signature' => 'Direction',
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors(['academic_period_id']);

    $bulletinA->refresh();
    $bulletinB->refresh();

    expect((int) $bulletinA->academic_period_id)->toBe($period1->id);
    expect((int) $bulletinB->academic_period_id)->toBe($period2->id);
});

