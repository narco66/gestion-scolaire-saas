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
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function autoPdfAdmin(Tenant $tenant): User
{
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    return $user;
}

function autoPdfEleve(Tenant $tenant): Eleve
{
    $classe = Classe::factory()->create(['tenant_id' => $tenant->id]);
    $famille = Famille::factory()->create(['tenant_id' => $tenant->id]);

    return Eleve::factory()->create([
        'tenant_id' => $tenant->id,
        'classe_id' => $classe->id,
        'famille_id' => $famille->id,
    ]);
}

function autoPdfPeriod(Tenant $tenant): AcademicPeriod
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

test('bulletin create stores pdf automatically', function () {
    Storage::fake('public');

    $tenant = Tenant::factory()->create();
    $user = autoPdfAdmin($tenant);
    $eleve = autoPdfEleve($tenant);
    $period = autoPdfPeriod($tenant);

    $response = $this->actingAs($user)->post('/bulletins', [
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'periode' => $period->name,
        'moyenne' => 12.5,
        'appreciations' => 'Bien',
        'signature' => 'Direction',
    ]);

    $response->assertRedirect('/bulletins');

    $bulletin = Bulletin::query()->firstOrFail();
    expect($bulletin->pdf)->not->toBeNull();
    expect($bulletin->pdf)->toStartWith('storage/bulletins/' . $tenant->id . '/');

    $relativePath = str_starts_with($bulletin->pdf, 'storage/')
        ? substr($bulletin->pdf, 8)
        : $bulletin->pdf;

    Storage::disk('public')->assertExists($relativePath);
});

test('bulletin update regenerates and keeps stored pdf path', function () {
    Storage::fake('public');

    $tenant = Tenant::factory()->create();
    $user = autoPdfAdmin($tenant);
    $eleve = autoPdfEleve($tenant);
    $period = autoPdfPeriod($tenant);

    $bulletin = Bulletin::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'periode' => $period->name,
        'moyenne' => 10.0,
    ]);

    $response = $this->actingAs($user)->put(route('bulletins.update', $bulletin), [
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'periode' => $period->name,
        'moyenne' => 15.75,
        'appreciations' => 'Tres bien',
        'signature' => 'Direction',
    ]);

    $response->assertRedirect('/bulletins');

    $bulletin->refresh();
    expect($bulletin->pdf)->toBe('storage/bulletins/' . $tenant->id . '/bulletin-' . $bulletin->id . '.pdf');

    Storage::disk('public')->assertExists('bulletins/' . $tenant->id . '/bulletin-' . $bulletin->id . '.pdf');
});

test('bulletin delete removes stored pdf file', function () {
    Storage::fake('public');

    $tenant = Tenant::factory()->create();
    $user = autoPdfAdmin($tenant);
    $eleve = autoPdfEleve($tenant);
    $period = autoPdfPeriod($tenant);

    $bulletin = Bulletin::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'periode' => $period->name,
        'moyenne' => 11.25,
        'pdf' => 'storage/bulletins/' . $tenant->id . '/bulletin-temp-' . $period->id . '.pdf',
    ]);

    Storage::disk('public')->put('bulletins/' . $tenant->id . '/bulletin-temp-' . $period->id . '.pdf', 'fake-pdf');
    Storage::disk('public')->assertExists('bulletins/' . $tenant->id . '/bulletin-temp-' . $period->id . '.pdf');

    $response = $this->actingAs($user)->delete(route('bulletins.destroy', $bulletin));

    $response->assertRedirect('/bulletins');
    $this->assertDatabaseMissing('bulletins', ['id' => $bulletin->id]);
    Storage::disk('public')->assertMissing('bulletins/' . $tenant->id . '/bulletin-temp-' . $period->id . '.pdf');
});
