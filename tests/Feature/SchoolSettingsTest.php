<?php

use App\Models\AcademicPeriod;
use App\Models\SchoolYear;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    $this->tenant = $tenant;
    $this->user = $user;
});

test('admin can create school year', function () {
    $response = $this->actingAs($this->user)->post('/school-years', [
        'name' => '2026-2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-07-15',
        'is_active' => 1,
    ]);

    $response->assertRedirect('/school-years');
    $this->assertDatabaseHas('school_years', [
        'tenant_id' => $this->tenant->id,
        'name' => '2026-2027',
        'is_active' => true,
    ]);
});

test('admin can create academic period', function () {
    $year = SchoolYear::create([
        'tenant_id' => $this->tenant->id,
        'name' => '2026-2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-07-15',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->user)->post('/academic-periods', [
        'school_year_id' => $year->id,
        'name' => 'Trimestre 1',
        'type' => 'trimester',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-20',
        'is_closed' => 0,
    ]);

    $response->assertRedirect('/academic-periods');
    $this->assertDatabaseHas('academic_periods', [
        'tenant_id' => $this->tenant->id,
        'school_year_id' => $year->id,
        'name' => 'Trimestre 1',
    ]);
});

test('school year end date must be after start date', function () {
    $response = $this->actingAs($this->user)->post('/school-years', [
        'name' => '2026-2027',
        'start_date' => '2026-09-01',
        'end_date' => '2026-01-01',
    ]);

    $response->assertSessionHasErrors('end_date');
    expect(SchoolYear::count())->toBe(0);
});
