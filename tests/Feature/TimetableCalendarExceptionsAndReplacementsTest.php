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
use App\Models\TimeSlot;
use App\Services\TimetableConflictService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function ttcalFixture(): array
{
    $tenant = Tenant::factory()->create();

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

    $timetable = Timetable::create([
        'tenant_id' => $tenant->id,
        'name' => 'Planning Base',
        'school_year_id' => $year->id,
        'academic_period_id' => $period->id,
        'status' => 'draft',
        'week_pattern' => 'standard',
        'use_time_slots' => true,
    ]);

    $classe = Classe::factory()->create(['tenant_id' => $tenant->id, 'nom' => '5e B']);
    $teacher = Enseignant::factory()->create(['tenant_id' => $tenant->id, 'email' => 'teacher1@example.test']);
    $teacher2 = Enseignant::factory()->create(['tenant_id' => $tenant->id, 'email' => 'teacher2@example.test']);
    $room = Salle::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Salle C1',
        'capacite' => 40,
        'type' => 'Classe',
        'equipements' => ['Projecteur'],
    ]);
    $room2 = Salle::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Salle C2',
        'capacite' => 40,
        'type' => 'Classe',
        'equipements' => ['Projecteur'],
    ]);
    $subject = Matiere::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Physique',
        'code' => 'PHY',
        'coefficient' => 3,
    ]);
    $slot = TimeSlot::create([
        'tenant_id' => $tenant->id,
        'label' => '08:00-09:00',
        'start_time' => '08:00',
        'end_time' => '09:00',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    return compact('tenant', 'year', 'period', 'timetable', 'classe', 'teacher', 'teacher2', 'room', 'room2', 'subject', 'slot');
}

test('calendar exception blocks scheduling on matching date and scope', function () {
    $fx = ttcalFixture();

    TimetableException::create([
        'tenant_id' => $fx['tenant']->id,
        'timetable_id' => $fx['timetable']->id,
        'exception_date' => '2026-10-15',
        'label' => 'Jour ferie national',
        'type' => 'holiday',
        'scope' => 'all',
        'blocks_scheduling' => true,
        'status' => 'active',
    ]);

    /** @var TimetableConflictService $service */
    $service = app(TimetableConflictService::class);

    $payload = [
        'tenant_id' => $fx['tenant']->id,
        'timetable_id' => $fx['timetable']->id,
        'day_of_week' => 4,
        'entry_date' => '2026-10-15',
        'time_slot_id' => $fx['slot']->id,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['teacher']->id,
        'salle_id' => $fx['room']->id,
    ];

    $conflicts = $service->detectConflicts($payload);
    $messages = $service->conflictMessages($conflicts);

    expect($conflicts)->toHaveKey('calendar_exception')
        ->and($messages[0] ?? '')->toContain('Conflit calendrier');
});

test('replacement occupancy conflicts are detected on same real date', function () {
    $fx = ttcalFixture();

    $baseEntry = TimetableEntry::create([
        'tenant_id' => $fx['tenant']->id,
        'timetable_id' => $fx['timetable']->id,
        'day_of_week' => 2,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'time_slot_id' => $fx['slot']->id,
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['teacher']->id,
        'salle_id' => $fx['room']->id,
        'matiere_id' => $fx['subject']->id,
        'status' => 'published',
    ]);

    $otherClass = Classe::factory()->create(['tenant_id' => $fx['tenant']->id, 'nom' => '5e C']);
    $otherEntry = TimetableEntry::create([
        'tenant_id' => $fx['tenant']->id,
        'timetable_id' => $fx['timetable']->id,
        'day_of_week' => 2,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'time_slot_id' => $fx['slot']->id,
        'classe_id' => $otherClass->id,
        'enseignant_id' => $fx['teacher2']->id,
        'salle_id' => $fx['room2']->id,
        'matiere_id' => $fx['subject']->id,
        'status' => 'published',
    ]);

    TimetableReplacement::create([
        'tenant_id' => $fx['tenant']->id,
        'timetable_id' => $fx['timetable']->id,
        'timetable_entry_id' => $otherEntry->id,
        'replacement_date' => '2026-10-14',
        'replacement_enseignant_id' => $fx['teacher']->id, // teacher1 already assigned via replacement that day
        'replacement_salle_id' => $fx['room']->id, // room1 also occupied via replacement
        'start_time' => '08:00',
        'end_time' => '09:00',
        'status' => 'confirmed',
        'reason' => 'Remplacement test',
    ]);

    /** @var TimetableConflictService $service */
    $service = app(TimetableConflictService::class);

    $payload = [
        'tenant_id' => $fx['tenant']->id,
        'timetable_id' => $fx['timetable']->id,
        'replacement_for_entry_id' => $baseEntry->id,
        'day_of_week' => 2,
        'entry_date' => '2026-10-14',
        'start_time' => '08:00',
        'end_time' => '09:00',
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['teacher']->id,
        'salle_id' => $fx['room']->id,
    ];

    $conflicts = $service->detectConflicts($payload, $baseEntry);
    $messages = $service->conflictMessages($conflicts);

    expect($conflicts)->toHaveKey('replacement_enseignant')
        ->and($conflicts)->toHaveKey('replacement_salle')
        ->and($messages)->not->toBeEmpty();
});

