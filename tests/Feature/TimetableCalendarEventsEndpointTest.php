<?php

use App\Models\AcademicPeriod;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Matiere;
use App\Models\Salle;
use App\Models\SchoolYear;
use App\Models\Tenant;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function ttcalEventsAdmin(Tenant $tenant): User
{
    $user = User::factory()->create([
        'tenant_id' => $tenant->id,
        'email' => 'calendar-admin@example.test',
    ]);
    Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

function ttcalEventsFixture(Tenant $tenant): array
{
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

    $classe = Classe::factory()->create(['tenant_id' => $tenant->id, 'nom' => '5e B', 'niveau' => '5e']);
    $enseignant = Enseignant::factory()->create([
        'tenant_id' => $tenant->id,
        'nom' => 'Keita',
        'prenom' => 'Awa',
        'email' => 'awa.keita@example.test',
    ]);
    $salle = Salle::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Salle C1',
        'capacite' => 40,
        'type' => 'Classe',
        'equipements' => [],
    ]);
    $matiere = Matiere::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Francais',
        'code' => 'FRA-5B',
        'coefficient' => 4,
    ]);

    $timetable = Timetable::create([
        'tenant_id' => $tenant->id,
        'name' => 'Planning 5e B T1',
        'school_year_id' => $year->id,
        'academic_period_id' => $period->id,
        'week_pattern' => 'standard',
        'status' => 'published',
        'use_time_slots' => false,
    ]);

    return compact('year', 'period', 'classe', 'enseignant', 'salle', 'matiere', 'timetable');
}

test('calendar page and events endpoint return filtered timetable events payload', function () {
    $tenant = Tenant::factory()->create();
    $user = ttcalEventsAdmin($tenant);
    $fx = ttcalEventsFixture($tenant);

    TimetableEntry::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'day_of_week' => 1, // lundi
        'start_time' => '08:00',
        'end_time' => '09:00',
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['enseignant']->id,
        'salle_id' => $fx['salle']->id,
        'matiere_id' => $fx['matiere']->id,
        'status' => 'published',
    ]);

    $this->actingAs($user)
        ->get(route('timetables.calendar', ['timetable_id' => $fx['timetable']->id]))
        ->assertOk()
        ->assertSee('Calendrier Emplois du temps')
        ->assertSee('EDT V2');

    $response = $this->actingAs($user)->getJson(route('api.timetables.events', [
        'timetable_id' => $fx['timetable']->id,
        'view' => 'class',
        'classe_id' => $fx['classe']->id,
        'start' => '2026-10-12',
        'end' => '2026-10-19',
    ]));

    $response->assertOk()
        ->assertJsonPath('meta.source', 'v2')
        ->assertJsonPath('meta.scope', 'class')
        ->assertJsonCount(1, 'events');

    $event = $response->json('events.0');
    expect($event['title'])->toContain('Francais')
        ->and($event['start'])->toContain('2026-10-12T08:00')
        ->and($event['extendedProps']['class_name'])->toBe('5e B')
        ->and($event['extendedProps']['teacher_name'])->toContain('Keita')
        ->and($event['extendedProps']['room_name'])->toBe('Salle C1')
        ->and($event['extendedProps']['status'])->toBe('published');
});

test('calendar events endpoint requires authentication', function () {
    $this->get('/api/timetables/events')
        ->assertRedirect();
});

test('calendar weekly pdf export returns downloadable pdf', function () {
    $tenant = Tenant::factory()->create();
    $user = ttcalEventsAdmin($tenant);
    $fx = ttcalEventsFixture($tenant);

    TimetableEntry::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'day_of_week' => 1,
        'start_time' => '10:00',
        'end_time' => '11:00',
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['enseignant']->id,
        'salle_id' => $fx['salle']->id,
        'matiere_id' => $fx['matiere']->id,
        'status' => 'published',
    ]);

    $response = $this->actingAs($user)->get(route('timetables.calendar.export-pdf', [
        'timetable_id' => $fx['timetable']->id,
        'view' => 'class',
        'classe_id' => $fx['classe']->id,
        'start' => '2026-10-12',
        'end' => '2026-10-19',
    ]));

    $response->assertOk();
    expect(strtolower((string) $response->headers->get('content-type')))->toContain('pdf');
    expect((string) $response->headers->get('content-disposition'))->toContain('.pdf');
});

test('calendar free slot suggestions endpoint returns available slots for conflict resolution', function () {
    $tenant = Tenant::factory()->create();
    $user = ttcalEventsAdmin($tenant);
    $fx = ttcalEventsFixture($tenant);

    TimetableEntry::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'day_of_week' => 1,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['enseignant']->id,
        'salle_id' => $fx['salle']->id,
        'matiere_id' => $fx['matiere']->id,
        'status' => 'published',
    ]);

    $response = $this->actingAs($user)->postJson(route('api.timetables.free-slot-suggestions'), [
        'timetable_id' => $fx['timetable']->id,
        'day_of_week' => 1,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['enseignant']->id,
        'salle_id' => $fx['salle']->id,
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'conflicts',
            'messages',
            'suggestions',
        ]);

    expect($response->json('conflicts'))->toContain('classe')
        ->and($response->json('conflicts'))->toContain('enseignant')
        ->and($response->json('conflicts'))->toContain('salle');
    expect($response->json('suggestions'))->toBeArray();
});
