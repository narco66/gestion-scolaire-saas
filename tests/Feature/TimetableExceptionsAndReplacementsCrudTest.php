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
use App\Models\TimetableException;
use App\Models\TimetableReplacement;
use App\Models\TimetableVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function tterAdmin(Tenant $tenant): User
{
    $user = User::factory()->create(['tenant_id' => $tenant->id, 'email' => 'tt-er-admin@example.test']);
    Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');
    return $user;
}

function tterFixture(Tenant $tenant): array
{
    $year = SchoolYear::create([
        'tenant_id' => $tenant->id, 'name' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2027-07-15', 'is_active' => true,
    ]);
    $period = AcademicPeriod::create([
        'tenant_id' => $tenant->id, 'school_year_id' => $year->id, 'name' => 'T1', 'type' => 'trimester',
        'start_date' => '2026-09-01', 'end_date' => '2026-12-20', 'is_closed' => false,
    ]);
    $tt = Timetable::create([
        'tenant_id' => $tenant->id, 'name' => 'Planning test', 'school_year_id' => $year->id, 'academic_period_id' => $period->id,
        'week_pattern' => 'standard', 'status' => 'draft', 'use_time_slots' => true,
    ]);
    $classe = Classe::factory()->create(['tenant_id' => $tenant->id]);
    $teacher = Enseignant::factory()->create(['tenant_id' => $tenant->id, 'email' => 'teacher-a@example.test']);
    $teacher2 = Enseignant::factory()->create(['tenant_id' => $tenant->id, 'email' => 'teacher-b@example.test']);
    $room = Salle::create(['tenant_id' => $tenant->id, 'nom' => 'S1', 'capacite' => 30, 'type' => 'Classe', 'equipements' => []]);
    $room2 = Salle::create(['tenant_id' => $tenant->id, 'nom' => 'S2', 'capacite' => 30, 'type' => 'Classe', 'equipements' => []]);
    $subject = Matiere::create(['tenant_id' => $tenant->id, 'nom' => 'Maths', 'code' => 'MAT', 'coefficient' => 4]);
    $entry = TimetableEntry::create([
        'tenant_id' => $tenant->id, 'timetable_id' => $tt->id, 'day_of_week' => 2, 'start_time' => '08:00', 'end_time' => '09:00',
        'classe_id' => $classe->id, 'enseignant_id' => $teacher->id, 'salle_id' => $room->id, 'matiere_id' => $subject->id, 'status' => 'published',
    ]);
    $otherClass = Classe::factory()->create(['tenant_id' => $tenant->id]);
    $otherEntry = TimetableEntry::create([
        'tenant_id' => $tenant->id, 'timetable_id' => $tt->id, 'day_of_week' => 2, 'start_time' => '08:00', 'end_time' => '09:00',
        'classe_id' => $otherClass->id, 'enseignant_id' => $teacher2->id, 'salle_id' => $room2->id, 'matiere_id' => $subject->id, 'status' => 'published',
    ]);
    return compact('tt', 'classe', 'teacher', 'teacher2', 'room', 'room2', 'subject', 'entry', 'otherEntry');
}

test('exception screens render and exception can be created', function () {
    $tenant = Tenant::factory()->create();
    $user = tterAdmin($tenant);
    $fx = tterFixture($tenant);

    $this->actingAs($user)
        ->get(route('timetable-exceptions.index'))
        ->assertOk()
        ->assertSee('Exceptions calendaires');

    $this->actingAs($user)
        ->get(route('timetable-exceptions.create', ['timetable_id' => $fx['tt']->id]))
        ->assertOk()
        ->assertSee('Nouvelle exception calendaire');

    $this->actingAs($user)
        ->post(route('timetable-exceptions.store'), [
            'timetable_id' => $fx['tt']->id,
            'exception_date' => '2026-10-20',
            'label' => 'Examen blanc',
            'type' => 'exam',
            'scope' => 'class',
            'classe_id' => $fx['classe']->id,
            'blocks_scheduling' => 1,
            'status' => 'active',
        ])
        ->assertRedirect(route('timetable-exceptions.index', ['timetable_id' => $fx['tt']->id]));

    $this->assertDatabaseHas('timetable_exceptions', [
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['tt']->id,
        'label' => 'Examen blanc',
    ]);
});

test('exception can be edited and cancelled', function () {
    $tenant = Tenant::factory()->create();
    $user = tterAdmin($tenant);
    $fx = tterFixture($tenant);

    $exception = TimetableException::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['tt']->id,
        'exception_date' => '2026-10-20',
        'label' => 'Jour ferie',
        'type' => 'holiday',
        'scope' => 'all',
        'blocks_scheduling' => true,
        'status' => 'active',
    ]);

    $this->actingAs($user)
        ->get(route('timetable-exceptions.edit', $exception))
        ->assertOk()
        ->assertSee('Modifier exception calendaire');

    $this->actingAs($user)
        ->put(route('timetable-exceptions.update', $exception), [
            'timetable_id' => $fx['tt']->id,
            'exception_date' => '2026-10-21',
            'label' => 'Examen de rattrapage',
            'type' => 'exam',
            'scope' => 'class',
            'classe_id' => $fx['classe']->id,
            'blocks_scheduling' => 0,
            'status' => 'active',
        ])
        ->assertRedirect(route('timetable-exceptions.index', ['timetable_id' => $fx['tt']->id]));

    $this->assertDatabaseHas('timetable_exceptions', [
        'id' => $exception->id,
        'label' => 'Examen de rattrapage',
        'type' => 'exam',
        'status' => 'active',
    ]);

    $this->actingAs($user)
        ->post(route('timetable-exceptions.cancel', $exception))
        ->assertRedirect(route('timetable-exceptions.index', ['timetable_id' => $fx['tt']->id]));

    $this->assertDatabaseHas('timetable_exceptions', [
        'id' => $exception->id,
        'status' => 'cancelled',
    ]);
});

test('replacement screen creates valid replacement and rejects conflicting one', function () {
    $tenant = Tenant::factory()->create();
    $user = tterAdmin($tenant);
    $fx = tterFixture($tenant);

    TimetableReplacement::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['tt']->id,
        'timetable_entry_id' => $fx['otherEntry']->id,
        'replacement_date' => '2026-10-21',
        'replacement_enseignant_id' => $fx['teacher']->id,
        'replacement_salle_id' => $fx['room']->id,
        'status' => 'confirmed',
        'start_time' => '08:00',
        'end_time' => '09:00',
    ]);

    $this->actingAs($user)
        ->get(route('timetable-replacements.create', ['timetable_id' => $fx['tt']->id]))
        ->assertOk()
        ->assertSee('Nouveau remplacement');

    $this->actingAs($user)
        ->postJson(route('timetable-replacements.store'), [
            'timetable_entry_id' => $fx['entry']->id,
            'replacement_date' => '2026-10-21',
            'replacement_enseignant_id' => $fx['teacher']->id,
            'replacement_salle_id' => $fx['room']->id,
            'status' => 'planned',
            'start_time' => '08:00',
            'end_time' => '09:00',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['replacement_date']);

    $this->actingAs($user)
        ->post(route('timetable-replacements.store'), [
            'timetable_entry_id' => $fx['entry']->id,
            'replacement_date' => '2026-10-22',
            'replacement_enseignant_id' => $fx['teacher2']->id,
            'replacement_salle_id' => $fx['room2']->id,
            'status' => 'confirmed',
            'reason' => 'Absence enseignant',
        ])
        ->assertRedirect(route('timetable-replacements.index', ['timetable_id' => $fx['tt']->id]));

    $this->assertDatabaseHas('timetable_replacements', [
        'tenant_id' => $tenant->id,
        'timetable_entry_id' => $fx['entry']->id,
        'replacement_date' => '2026-10-22 00:00:00',
    ]);
});

test('replacement can be edited and cancelled', function () {
    $tenant = Tenant::factory()->create();
    $user = tterAdmin($tenant);
    $fx = tterFixture($tenant);

    $replacement = TimetableReplacement::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['tt']->id,
        'timetable_entry_id' => $fx['entry']->id,
        'replacement_date' => '2026-10-25',
        'replacement_enseignant_id' => $fx['teacher2']->id,
        'replacement_salle_id' => $fx['room2']->id,
        'status' => 'planned',
        'reason' => 'Absence',
    ]);

    $this->actingAs($user)
        ->get(route('timetable-replacements.edit', $replacement))
        ->assertOk()
        ->assertSee('Modifier remplacement');

    $this->actingAs($user)
        ->put(route('timetable-replacements.update', $replacement), [
            'timetable_entry_id' => $fx['entry']->id,
            'replacement_date' => '2026-10-26',
            'replacement_enseignant_id' => $fx['teacher']->id,
            'replacement_salle_id' => $fx['room']->id,
            'status' => 'confirmed',
            'reason' => 'Retour planifie',
        ])
        ->assertRedirect(route('timetable-replacements.index', ['timetable_id' => $fx['tt']->id]));

    $this->assertDatabaseHas('timetable_replacements', [
        'id' => $replacement->id,
        'status' => 'confirmed',
        'reason' => 'Retour planifie',
        'replacement_date' => '2026-10-26 00:00:00',
    ]);

    $this->actingAs($user)
        ->post(route('timetable-replacements.cancel', $replacement))
        ->assertRedirect(route('timetable-replacements.index', ['timetable_id' => $fx['tt']->id]));

    $this->assertDatabaseHas('timetable_replacements', [
        'id' => $replacement->id,
        'status' => 'cancelled',
    ]);
});

test('replacement update and cancel support json responses for calendar ajax flow', function () {
    $tenant = Tenant::factory()->create();
    $user = tterAdmin($tenant);
    $fx = tterFixture($tenant);

    $replacement = TimetableReplacement::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['tt']->id,
        'timetable_entry_id' => $fx['entry']->id,
        'replacement_date' => '2026-10-25',
        'replacement_enseignant_id' => $fx['teacher2']->id,
        'replacement_salle_id' => $fx['room2']->id,
        'replacement_matiere_id' => $fx['subject']->id,
        'status' => 'planned',
        'reason' => 'Test ajax',
        'notes' => 'Initial',
    ]);

    $updateResponse = $this->actingAs($user)->putJson(route('timetable-replacements.update', $replacement), [
        'timetable_entry_id' => $fx['entry']->id,
        'replacement_date' => '2026-10-26',
        'replacement_enseignant_id' => $fx['teacher']->id,
        'replacement_salle_id' => $fx['room']->id,
        'replacement_matiere_id' => $fx['subject']->id,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'status' => 'confirmed',
        'reason' => 'Maj ajax',
        'notes' => 'Maj via calendrier',
    ]);

    $updateResponse->assertOk()
        ->assertJsonPath('id', $replacement->id)
        ->assertJsonPath('status', 'confirmed')
        ->assertJsonPath('reason', 'Maj ajax');

    $this->assertDatabaseHas('timetable_replacements', [
        'id' => $replacement->id,
        'status' => 'confirmed',
        'reason' => 'Maj ajax',
        'replacement_date' => '2026-10-26 00:00:00',
    ]);

    $cancelResponse = $this->actingAs($user)->postJson(route('timetable-replacements.cancel', $replacement));
    $cancelResponse->assertOk()
        ->assertJsonPath('replacement_id', $replacement->id)
        ->assertJsonPath('status', 'cancelled');

    $this->assertDatabaseHas('timetable_replacements', [
        'id' => $replacement->id,
        'status' => 'cancelled',
    ]);
});

test('exception and replacement actions create timetable version snapshots', function () {
    $tenant = Tenant::factory()->create();
    $user = tterAdmin($tenant);
    $fx = tterFixture($tenant);

    $this->actingAs($user)->post(route('timetable-exceptions.store'), [
        'timetable_id' => $fx['tt']->id,
        'exception_date' => '2026-11-02',
        'label' => 'Fermeture',
        'type' => 'closure',
        'scope' => 'all',
        'blocks_scheduling' => 1,
        'status' => 'active',
    ])->assertRedirect();

    $exception = TimetableException::query()->latest('id')->first();
    $this->actingAs($user)->post(route('timetable-exceptions.cancel', $exception))->assertRedirect();

    $this->actingAs($user)->post(route('timetable-replacements.store'), [
        'timetable_entry_id' => $fx['entry']->id,
        'replacement_date' => '2026-11-03',
        'replacement_enseignant_id' => $fx['teacher2']->id,
        'replacement_salle_id' => $fx['room2']->id,
        'status' => 'planned',
    ])->assertRedirect();

    $replacement = TimetableReplacement::query()->latest('id')->first();
    $this->actingAs($user)->post(route('timetable-replacements.cancel', $replacement))->assertRedirect();

    expect(TimetableVersion::query()->where('timetable_id', $fx['tt']->id)->where('event_type', 'exception.created')->exists())->toBeTrue()
        ->and(TimetableVersion::query()->where('timetable_id', $fx['tt']->id)->where('event_type', 'exception.cancelled')->exists())->toBeTrue()
        ->and(TimetableVersion::query()->where('timetable_id', $fx['tt']->id)->where('event_type', 'replacement.created')->exists())->toBeTrue()
        ->and(TimetableVersion::query()->where('timetable_id', $fx['tt']->id)->where('event_type', 'replacement.cancelled')->exists())->toBeTrue();
});
