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

test('bulletin show displays rank in class for period', function () {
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

    $e1 = Eleve::factory()->create(['tenant_id' => $tenant->id, 'famille_id' => $famille->id, 'classe_id' => $classe->id]);
    $e2 = Eleve::factory()->create(['tenant_id' => $tenant->id, 'famille_id' => $famille->id, 'classe_id' => $classe->id]);

    Bulletin::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $e1->id,
        'academic_period_id' => $period->id,
        'periode' => 'Trimestre 1',
        'moyenne' => 14.5,
    ]);

    $target = Bulletin::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $e2->id,
        'academic_period_id' => $period->id,
        'periode' => 'Trimestre 1',
        'moyenne' => 12.0,
    ]);

    $response = $this->actingAs($user)->get("/bulletins/{$target->id}");

    $response->assertOk();
    $response->assertSee('2 / 2');
});
