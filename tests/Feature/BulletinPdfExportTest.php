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

test('authorized user can export bulletin as pdf', function () {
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

    $bulletin = Bulletin::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'periode' => 'Trimestre 1',
        'moyenne' => 14.2,
    ]);

    $response = $this->actingAs($user)->get(route('bulletins.exportPdf', $bulletin));

    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');
});

test('user cannot export bulletin pdf from another tenant', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenantA->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    $classe = Classe::factory()->create(['tenant_id' => $tenantB->id]);
    $famille = Famille::factory()->create(['tenant_id' => $tenantB->id]);

    $year = SchoolYear::create([
        'tenant_id' => $tenantB->id,
        'name' => '2026-2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-07-15',
        'is_active' => true,
    ]);

    $period = AcademicPeriod::create([
        'tenant_id' => $tenantB->id,
        'school_year_id' => $year->id,
        'name' => 'Trimestre 1',
        'type' => 'trimester',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-20',
        'is_closed' => false,
    ]);

    $eleve = Eleve::factory()->create([
        'tenant_id' => $tenantB->id,
        'famille_id' => $famille->id,
        'classe_id' => $classe->id,
    ]);

    $bulletin = Bulletin::create([
        'tenant_id' => $tenantB->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'periode' => 'Trimestre 1',
        'moyenne' => 10.0,
    ]);

    $response = $this->actingAs($user)->get(route('bulletins.exportPdf', $bulletin));

    $response->assertRedirect(route('bulletins.index'));
    $response->assertSessionHas('error');
});
