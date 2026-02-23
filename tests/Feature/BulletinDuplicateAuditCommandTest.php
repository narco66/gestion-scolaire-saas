<?php

use App\Models\AcademicPeriod;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Famille;
use App\Models\SchoolYear;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

uses(RefreshDatabase::class);

function bulletinAuditEleve(Tenant $tenant): Eleve
{
    $classe = Classe::factory()->create(['tenant_id' => $tenant->id]);
    $famille = Famille::factory()->create(['tenant_id' => $tenant->id]);

    return Eleve::factory()->create([
        'tenant_id' => $tenant->id,
        'classe_id' => $classe->id,
        'famille_id' => $famille->id,
    ]);
}

function bulletinAuditPeriod(Tenant $tenant): AcademicPeriod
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

test('bulletin duplicate audit command reports duplicate groups and delete candidates', function () {
    Schema::table('bulletins', function (Blueprint $table): void {
        $table->dropUnique('bulletins_tenant_eleve_period_unique');
    });

    $tenant = Tenant::factory()->create();
    $eleve = bulletinAuditEleve($tenant);
    $period = bulletinAuditPeriod($tenant);

    $b1 = Bulletin::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'periode' => $period->name,
        'moyenne' => 10.0,
    ]);
    $b2 = Bulletin::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'periode' => $period->name,
        'moyenne' => 12.0,
    ]);

    Artisan::call('bulletins:audit-duplicates', ['--json' => true, '--tenant_id' => $tenant->id]);
    $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

    expect($payload['summary']['groups'])->toBe(1);
    expect($payload['summary']['rows_to_delete'])->toBe(1);
    expect($payload['duplicates'][0]['tenant_id'])->toBe($tenant->id);
    expect($payload['duplicates'][0]['eleve_id'])->toBe($eleve->id);
    expect($payload['duplicates'][0]['academic_period_id'])->toBe($period->id);
    expect($payload['duplicates'][0]['keep_id'])->toBe(max($b1->id, $b2->id));
    expect($payload['duplicates'][0]['delete_ids'])->toBe([min($b1->id, $b2->id)]);
});
