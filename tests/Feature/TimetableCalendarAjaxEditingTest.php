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
use App\Models\TimetableReplacement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function ttcalAjaxAdmin(Tenant $tenant): User
{
    $user = User::factory()->create([
        'tenant_id' => $tenant->id,
        'email' => 'calendar-ajax-admin@example.test',
    ]);
    Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

function ttcalAjaxFixture(Tenant $tenant): array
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
        'name' => 'T1',
        'type' => 'trimester',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-20',
        'is_closed' => false,
    ]);

    $timetable = Timetable::create([
        'tenant_id' => $tenant->id,
        'name' => 'Planning AJAX',
        'school_year_id' => $year->id,
        'academic_period_id' => $period->id,
        'week_pattern' => 'standard',
        'status' => 'draft',
        'use_time_slots' => false,
    ]);

    $classeA = Classe::factory()->create(['tenant_id' => $tenant->id, 'nom' => '4e A']);
    $classeB = Classe::factory()->create(['tenant_id' => $tenant->id, 'nom' => '4e B']);

    $teacherA = Enseignant::factory()->create([
        'tenant_id' => $tenant->id,
        'nom' => 'Ba',
        'prenom' => 'Kadi',
        'email' => 'kadi.ba@example.test',
    ]);
    $teacherB = Enseignant::factory()->create([
        'tenant_id' => $tenant->id,
        'nom' => 'Sy',
        'prenom' => 'Mamadou',
        'email' => 'mamadou.sy@example.test',
    ]);

    $roomA = Salle::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Salle A1',
        'capacite' => 35,
        'type' => 'Classe',
        'equipements' => [],
    ]);
    $roomB = Salle::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Salle B1',
        'capacite' => 35,
        'type' => 'Classe',
        'equipements' => [],
    ]);

    $math = Matiere::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Mathematiques',
        'code' => 'MATH-4',
        'coefficient' => 4,
    ]);

    $entryA = TimetableEntry::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $timetable->id,
        'day_of_week' => 2,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'classe_id' => $classeA->id,
        'enseignant_id' => $teacherA->id,
        'salle_id' => $roomA->id,
        'matiere_id' => $math->id,
        'status' => 'draft',
    ]);

    $entryB = TimetableEntry::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $timetable->id,
        'day_of_week' => 2,
        'start_time' => '09:00',
        'end_time' => '10:00',
        'classe_id' => $classeB->id,
        'enseignant_id' => $teacherB->id,
        'salle_id' => $roomB->id,
        'matiere_id' => $math->id,
        'status' => 'draft',
    ]);

    return compact('timetable', 'classeA', 'classeB', 'teacherA', 'teacherB', 'roomA', 'roomB', 'math', 'entryA', 'entryB');
}

test('calendar ajax entry edit returns 422 json on timetable conflict', function () {
    $tenant = Tenant::factory()->create();
    $user = ttcalAjaxAdmin($tenant);
    $fx = ttcalAjaxFixture($tenant);

    // On deplace entryB sur un creneau deja occupe par entryA en lui attribuant meme classe/prof/salle.
    $response = $this->actingAs($user)->putJson(route('timetable-entries.update', $fx['entryB']), [
        'day_of_week' => 2,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'classe_id' => $fx['classeA']->id,
        'enseignant_id' => $fx['teacherA']->id,
        'salle_id' => $fx['roomA']->id,
        'matiere_id' => $fx['math']->id,
        'status' => 'draft',
        'subject_label' => null,
        'group_label' => null,
        'notes' => 'Test conflit modal',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['start_time']);

    expect($response->json('errors.start_time.0'))->toContain('Conflit classe')
        ->and($response->json('errors.start_time.0'))->toContain('Conflit enseignant')
        ->and($response->json('errors.start_time.0'))->toContain('Conflit salle');
});

test('calendar ajax replacement edit returns 422 json on replacement conflict', function () {
    $tenant = Tenant::factory()->create();
    $user = ttcalAjaxAdmin($tenant);
    $fx = ttcalAjaxFixture($tenant);

    $replacementA = TimetableReplacement::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'timetable_entry_id' => $fx['entryA']->id,
        'replacement_date' => '2026-10-14',
        'replacement_enseignant_id' => $fx['teacherA']->id,
        'replacement_salle_id' => $fx['roomA']->id,
        'replacement_matiere_id' => $fx['math']->id,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'status' => 'confirmed',
        'reason' => 'Conflit source',
    ]);

    $replacementB = TimetableReplacement::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'timetable_entry_id' => $fx['entryB']->id,
        'replacement_date' => '2026-10-14',
        'replacement_enseignant_id' => $fx['teacherB']->id,
        'replacement_salle_id' => $fx['roomB']->id,
        'replacement_matiere_id' => $fx['math']->id,
        'start_time' => '09:00',
        'end_time' => '10:00',
        'status' => 'planned',
        'reason' => 'A modifier',
    ]);

    $response = $this->actingAs($user)->putJson(route('timetable-replacements.update', $replacementB), [
        'timetable_entry_id' => $fx['entryB']->id,
        'replacement_date' => '2026-10-14',
        'replacement_enseignant_id' => $fx['teacherA']->id,
        'replacement_salle_id' => $fx['roomA']->id,
        'replacement_matiere_id' => $fx['math']->id,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'status' => 'confirmed',
        'reason' => 'Conflit ajax',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['replacement_date']);

    expect($response->json('errors.replacement_date.0'))->toContain('Conflit remplacement');

    // non-regression: le remplacement source est toujours present
    $this->assertDatabaseHas('timetable_replacements', ['id' => $replacementA->id, 'status' => 'confirmed']);
});

