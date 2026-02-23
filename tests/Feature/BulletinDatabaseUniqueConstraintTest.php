<?php

use App\Models\AcademicPeriod;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Famille;
use App\Models\SchoolYear;
use App\Models\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function bulletinDbTenant(): Tenant
{
    return Tenant::factory()->create();
}

function bulletinDbEleve(Tenant $tenant): Eleve
{
    $classe = Classe::factory()->create(['tenant_id' => $tenant->id]);
    $famille = Famille::factory()->create(['tenant_id' => $tenant->id]);

    return Eleve::factory()->create([
        'tenant_id' => $tenant->id,
        'classe_id' => $classe->id,
        'famille_id' => $famille->id,
    ]);
}

function bulletinDbPeriod(Tenant $tenant): AcademicPeriod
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
        'is_closed' => false,
    ]);
}

test('database rejects duplicate bulletin for same tenant student and academic period', function () {
    $tenant = bulletinDbTenant();
    $eleve = bulletinDbEleve($tenant);
    $period = bulletinDbPeriod($tenant);

    Bulletin::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'periode' => $period->name,
        'moyenne' => 12.0,
    ]);

    $this->expectException(QueryException::class);

    Bulletin::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'periode' => $period->name,
        'moyenne' => 14.0,
    ]);
});

