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
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function ttv2Admin(Tenant $tenant): User
{
    $user = User::factory()->create([
        'tenant_id' => $tenant->id,
        'email' => 'admin-ttv2@example.test',
    ]);
    Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

function ttv2Fixture(Tenant $tenant): array
{
    $schoolYear = SchoolYear::create([
        'tenant_id' => $tenant->id,
        'name' => '2026-2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-07-15',
        'is_active' => true,
    ]);

    $period = AcademicPeriod::create([
        'tenant_id' => $tenant->id,
        'school_year_id' => $schoolYear->id,
        'name' => 'Trimestre 1',
        'type' => 'trimester',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-20',
        'is_closed' => false,
    ]);

    $classe = Classe::factory()->create([
        'tenant_id' => $tenant->id,
        'nom' => '6e A',
        'niveau' => '6e',
    ]);

    $enseignant = Enseignant::factory()->create([
        'tenant_id' => $tenant->id,
        'nom' => 'Diallo',
        'prenom' => 'Aminata',
        'email' => 'aminata.diallo@example.test',
    ]);

    $salle = Salle::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Salle B2',
        'capacite' => 35,
        'type' => 'Classe',
        'equipements' => ['Tableau'],
    ]);

    $matiere = Matiere::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Mathematiques',
        'code' => 'MAT-6A',
        'coefficient' => 4,
    ]);

    $slot1 = TimeSlot::create([
        'tenant_id' => $tenant->id,
        'label' => '08:00-09:00',
        'start_time' => '08:00',
        'end_time' => '09:00',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $slot2 = TimeSlot::create([
        'tenant_id' => $tenant->id,
        'label' => '09:00-10:00',
        'start_time' => '09:00',
        'end_time' => '10:00',
        'sort_order' => 2,
        'is_active' => true,
    ]);

    $timetable = Timetable::create([
        'tenant_id' => $tenant->id,
        'name' => 'Planning T1 6e',
        'school_year_id' => $schoolYear->id,
        'academic_period_id' => $period->id,
        'week_pattern' => 'standard',
        'status' => 'draft',
        'use_time_slots' => true,
    ]);

    return compact('schoolYear', 'period', 'classe', 'enseignant', 'salle', 'matiere', 'slot1', 'slot2', 'timetable');
}

function ttv2EntryPayload(array $fx, array $overrides = []): array
{
    return array_merge([
        'timetable_id' => $fx['timetable']->id,
        'day_of_week' => 1,
        'time_slot_id' => $fx['slot1']->id,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['enseignant']->id,
        'salle_id' => $fx['salle']->id,
        'matiere_id' => $fx['matiere']->id,
        'subject_label' => null,
        'status' => 'draft',
    ], $overrides);
}

test('v2 timetable entry creation is valid and harmonized grids render by class room and teacher', function () {
    $tenant = Tenant::factory()->create();
    $user = ttv2Admin($tenant);
    $fx = ttv2Fixture($tenant);

    $this->actingAs($user)
        ->post(route('timetable-entries.store', $fx['timetable']), ttv2EntryPayload($fx))
        ->assertRedirect(route('timetables.show', $fx['timetable']));

    $this->assertDatabaseHas('timetable_entries', [
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['enseignant']->id,
        'salle_id' => $fx['salle']->id,
    ]);

    $queries = [
        route('timetable-grids.classes', ['timetable_id' => $fx['timetable']->id, 'classe_id' => $fx['classe']->id]),
        route('timetable-grids.salles', ['timetable_id' => $fx['timetable']->id, 'salle_id' => $fx['salle']->id]),
        route('timetable-grids.enseignants', ['timetable_id' => $fx['timetable']->id, 'enseignant_id' => $fx['enseignant']->id]),
    ];

    foreach ($queries as $url) {
        $this->actingAs($user)
            ->get($url)
            ->assertOk()
            ->assertSee('Mathematiques')
            ->assertSee('Salle B2')
            ->assertSee('Diallo');
    }
});

test('v2 timetable entry creation rejects overlapping conflicts for class teacher and room', function () {
    $tenant = Tenant::factory()->create();
    $user = ttv2Admin($tenant);
    $fx = ttv2Fixture($tenant);

    TimetableEntry::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'day_of_week' => 1,
        'time_slot_id' => null,
        'start_time' => '08:00',
        'end_time' => '10:00',
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['enseignant']->id,
        'salle_id' => $fx['salle']->id,
        'matiere_id' => $fx['matiere']->id,
        'status' => 'published',
    ]);

    $response = $this->actingAs($user)->postJson(
        route('timetable-entries.store', $fx['timetable']),
        ttv2EntryPayload($fx, [
            'time_slot_id' => null,
            'start_time' => '09:00',
            'end_time' => '10:30',
        ])
    );

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['start_time']);

    expect($response->json('errors.start_time.0'))->toContain('Conflit classe')
        ->and($response->json('errors.start_time.0'))->toContain('Conflit enseignant')
        ->and($response->json('errors.start_time.0'))->toContain('Conflit salle');

    $this->assertDatabaseCount('timetable_entries', 1);
});

test('publishing a v2 timetable locks entry creation update and delete', function () {
    $tenant = Tenant::factory()->create();
    $user = ttv2Admin($tenant);
    $fx = ttv2Fixture($tenant);

    $entry = TimetableEntry::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'day_of_week' => 1,
        'time_slot_id' => $fx['slot1']->id,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['enseignant']->id,
        'salle_id' => $fx['salle']->id,
        'matiere_id' => $fx['matiere']->id,
        'status' => 'draft',
    ]);

    $this->actingAs($user)
        ->post(route('timetables.publish', $fx['timetable']))
        ->assertRedirect(route('timetables.show', $fx['timetable']));

    $entry->refresh();
    expect($entry->status)->toBe('published');

    $this->actingAs($user)
        ->postJson(route('timetable-entries.store', $fx['timetable']), ttv2EntryPayload($fx, [
            'time_slot_id' => $fx['slot2']->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]))
        ->assertStatus(422);

    $this->actingAs($user)
        ->putJson(route('timetable-entries.update', $entry), [
            'day_of_week' => 2,
            'time_slot_id' => $fx['slot1']->id,
            'start_time' => '08:00',
            'end_time' => '09:00',
            'classe_id' => $fx['classe']->id,
            'enseignant_id' => $fx['enseignant']->id,
            'salle_id' => $fx['salle']->id,
            'matiere_id' => $fx['matiere']->id,
            'status' => 'published',
        ])->assertStatus(422);

    $this->actingAs($user)
        ->deleteJson(route('timetable-entries.destroy', $entry))
        ->assertStatus(422);

    $this->assertDatabaseHas('timetable_entries', ['id' => $entry->id]);
});

test('grid view query count stays bounded to avoid n plus one regressions', function () {
    $tenant = Tenant::factory()->create();
    $user = ttv2Admin($tenant);
    $fx = ttv2Fixture($tenant);

    foreach (range(1, 10) as $i) {
        TimetableEntry::create([
            'tenant_id' => $tenant->id,
            'timetable_id' => $fx['timetable']->id,
            'day_of_week' => ($i % 5) + 1,
            'time_slot_id' => $i % 2 ? $fx['slot1']->id : $fx['slot2']->id,
            'start_time' => $i % 2 ? '08:00' : '09:00',
            'end_time' => $i % 2 ? '09:00' : '10:00',
            'classe_id' => $fx['classe']->id,
            'enseignant_id' => $fx['enseignant']->id,
            'salle_id' => $fx['salle']->id,
            'matiere_id' => $fx['matiere']->id,
            'status' => 'published',
            'subject_label' => 'Cours '.$i,
        ]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->actingAs($user)
        ->get(route('timetable-grids.classes', ['timetable_id' => $fx['timetable']->id, 'classe_id' => $fx['classe']->id]))
        ->assertOk()
        ->assertSee('Taux occupation');

    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queryCount)->toBeLessThanOrEqual(20);
});

test('grid by class applies real date exceptions and replacements in display', function () {
    $tenant = Tenant::factory()->create();
    $user = ttv2Admin($tenant);
    $fx = ttv2Fixture($tenant);

    $replacementTeacher = Enseignant::factory()->create([
        'tenant_id' => $tenant->id,
        'nom' => 'Traore',
        'prenom' => 'Moussa',
        'email' => 'moussa.traore@example.test',
    ]);
    $replacementRoom = Salle::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Salle Rempl.',
        'capacite' => 30,
        'type' => 'Classe',
        'equipements' => [],
    ]);
    $replacementSubject = Matiere::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Physique',
        'code' => 'PHY-6A',
        'coefficient' => 3,
    ]);

    $entry = TimetableEntry::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'day_of_week' => 1, // lundi
        'time_slot_id' => $fx['slot1']->id,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['enseignant']->id,
        'salle_id' => $fx['salle']->id,
        'matiere_id' => $fx['matiere']->id,
        'status' => 'published',
    ]);

    TimetableReplacement::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'timetable_entry_id' => $entry->id,
        'replacement_date' => '2026-10-12', // lundi
        'replacement_enseignant_id' => $replacementTeacher->id,
        'replacement_salle_id' => $replacementRoom->id,
        'replacement_matiere_id' => $replacementSubject->id,
        'status' => 'confirmed',
        'reason' => 'Formation',
    ]);

    TimetableException::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'exception_date' => '2026-10-12',
        'label' => 'Examen blanc',
        'type' => 'exam',
        'scope' => 'class',
        'classe_id' => $fx['classe']->id,
        'blocks_scheduling' => false,
        'status' => 'active',
        'start_time' => '08:00',
        'end_time' => '09:00',
    ]);

    $this->actingAs($user)
        ->get(route('timetable-grids.classes', [
            'timetable_id' => $fx['timetable']->id,
            'classe_id' => $fx['classe']->id,
            'schedule_date' => '2026-10-12',
        ]))
        ->assertOk()
        ->assertSee('Date appliquee:')
        ->assertSee('Remplacements:')
        ->assertSee('Physique')
        ->assertSee('Salle Rempl.')
        ->assertSee('Traore')
        ->assertSee('REMPLACEMENT')
        ->assertSee('Examen blanc');
});

test('daily view by class renders timeline with real date details', function () {
    $tenant = Tenant::factory()->create();
    $user = ttv2Admin($tenant);
    $fx = ttv2Fixture($tenant);

    $entry = TimetableEntry::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'day_of_week' => 1,
        'time_slot_id' => $fx['slot1']->id,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['enseignant']->id,
        'salle_id' => $fx['salle']->id,
        'matiere_id' => $fx['matiere']->id,
        'status' => 'published',
    ]);

    TimetableException::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'exception_date' => '2026-10-12',
        'label' => 'Evenement sportif',
        'type' => 'event',
        'scope' => 'class',
        'classe_id' => $fx['classe']->id,
        'blocks_scheduling' => false,
        'status' => 'active',
    ]);

    TimetableReplacement::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'timetable_entry_id' => $entry->id,
        'replacement_date' => '2026-10-12',
        'status' => 'planned',
        'reason' => 'Sortie',
    ]);

    $this->actingAs($user)
        ->get(route('timetable-daily.classes', [
            'timetable_id' => $fx['timetable']->id,
            'classe_id' => $fx['classe']->id,
            'schedule_date' => '2026-10-12',
        ]))
        ->assertOk()
        ->assertSee('Vue journaliere par classe')
        ->assertSee('Date reelle')
        ->assertSee('Remplacements (jour)')
        ->assertSee('Evenement sportif')
        ->assertSee('REMPLACEMENT')
        ->assertSee('Motif remplacement: Sortie');
});

test('weekly and daily timetable exports return downloadable pdf and excel', function () {
    $tenant = Tenant::factory()->create();
    $user = ttv2Admin($tenant);
    $fx = ttv2Fixture($tenant);

    TimetableEntry::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'day_of_week' => 1,
        'time_slot_id' => $fx['slot1']->id,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['enseignant']->id,
        'salle_id' => $fx['salle']->id,
        'matiere_id' => $fx['matiere']->id,
        'status' => 'published',
    ]);

    $weeklyPdf = $this->actingAs($user)
        ->get(route('timetable-exports.weekly', [
            'scope' => 'classes',
            'format' => 'pdf',
            'timetable_id' => $fx['timetable']->id,
            'classe_id' => $fx['classe']->id,
        ]))
        ->assertOk();
    expect(strtolower((string) $weeklyPdf->headers->get('content-type')))->toContain('pdf');
    expect((string) $weeklyPdf->headers->get('content-disposition'))->toContain('.pdf');

    $weeklyXlsx = $this->actingAs($user)
        ->get(route('timetable-exports.weekly', [
            'scope' => 'classes',
            'format' => 'xlsx',
            'timetable_id' => $fx['timetable']->id,
            'classe_id' => $fx['classe']->id,
        ]))
        ->assertOk();
    expect((string) $weeklyXlsx->headers->get('content-disposition'))->toContain('.xlsx');

    $dailyPdf = $this->actingAs($user)
        ->get(route('timetable-exports.daily', [
            'scope' => 'classes',
            'format' => 'pdf',
            'timetable_id' => $fx['timetable']->id,
            'classe_id' => $fx['classe']->id,
            'schedule_date' => '2026-10-12',
        ]))
        ->assertOk();
    expect(strtolower((string) $dailyPdf->headers->get('content-type')))->toContain('pdf');

    $dailyXlsx = $this->actingAs($user)
        ->get(route('timetable-exports.daily', [
            'scope' => 'classes',
            'format' => 'xlsx',
            'timetable_id' => $fx['timetable']->id,
            'classe_id' => $fx['classe']->id,
            'schedule_date' => '2026-10-12',
        ]))
        ->assertOk();
    expect((string) $dailyXlsx->headers->get('content-disposition'))->toContain('.xlsx');
});

test('timetable versions snapshots are created on create entry and publish and shown on planning page', function () {
    $tenant = Tenant::factory()->create();
    $user = ttv2Admin($tenant);
    $fx = ttv2Fixture($tenant);

    expect(TimetableVersion::query()->count())->toBe(0);

    $this->actingAs($user)
        ->post(route('timetable-entries.store', $fx['timetable']), ttv2EntryPayload($fx))
        ->assertRedirect(route('timetables.show', $fx['timetable']));

    $entryVersion = TimetableVersion::query()->where('timetable_id', $fx['timetable']->id)->where('event_type', 'entry.created')->first();
    expect($entryVersion)->not->toBeNull();
    expect($entryVersion->snapshot['timetable']['entry_count'] ?? null)->toBe(1);

    $this->actingAs($user)
        ->post(route('timetables.publish', $fx['timetable']))
        ->assertRedirect(route('timetables.show', $fx['timetable']));

    $publishVersion = TimetableVersion::query()->where('timetable_id', $fx['timetable']->id)->where('event_type', 'timetable.published')->first();
    expect($publishVersion)->not->toBeNull();

    $this->actingAs($user)
        ->get(route('timetables.show', $fx['timetable']))
        ->assertOk()
        ->assertSee('Versions recentes (snapshots)')
        ->assertSee('entry.created')
        ->assertSee('timetable.published');
});

test('free slots views for teacher and room show available and unavailable slots on real date', function () {
    $tenant = Tenant::factory()->create();
    $user = ttv2Admin($tenant);
    $fx = ttv2Fixture($tenant);

    TimetableEntry::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'day_of_week' => 1, // lundi
        'time_slot_id' => $fx['slot1']->id,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['enseignant']->id,
        'salle_id' => $fx['salle']->id,
        'matiere_id' => $fx['matiere']->id,
        'status' => 'published',
    ]);

    $this->actingAs($user)
        ->get(route('timetable-free-slots.enseignants', [
            'timetable_id' => $fx['timetable']->id,
            'enseignant_id' => $fx['enseignant']->id,
            'schedule_date' => '2026-10-12',
        ]))
        ->assertOk()
        ->assertSee('Creneaux libres par enseignant')
        ->assertSee('Disponible pour planification')
        ->assertSee('Indisponible');

    $this->actingAs($user)
        ->get(route('timetable-free-slots.salles', [
            'timetable_id' => $fx['timetable']->id,
            'salle_id' => $fx['salle']->id,
            'schedule_date' => '2026-10-12',
        ]))
        ->assertOk()
        ->assertSee('Creneaux libres par salle')
        ->assertSee('Disponible pour planification')
        ->assertSee('Indisponible');
});

test('timetable versions compare page renders snapshot diff', function () {
    $tenant = Tenant::factory()->create();
    $user = ttv2Admin($tenant);
    $fx = ttv2Fixture($tenant);

    $this->actingAs($user)
        ->post(route('timetable-entries.store', $fx['timetable']), ttv2EntryPayload($fx))
        ->assertRedirect();

    $entry = TimetableEntry::query()->where('timetable_id', $fx['timetable']->id)->firstOrFail();

    $this->actingAs($user)
        ->put(route('timetable-entries.update', $entry), [
            'day_of_week' => 2,
            'time_slot_id' => $fx['slot2']->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'classe_id' => $fx['classe']->id,
            'enseignant_id' => $fx['enseignant']->id,
            'salle_id' => $fx['salle']->id,
            'matiere_id' => $fx['matiere']->id,
            'status' => 'draft',
        ])->assertRedirect();

    $versions = TimetableVersion::query()
        ->where('timetable_id', $fx['timetable']->id)
        ->orderByDesc('version_no')
        ->get();

    expect($versions->count())->toBeGreaterThanOrEqual(2);

    $this->actingAs($user)
        ->get(route('timetables.versions.compare', [
            'timetable' => $fx['timetable'],
            'left_version_id' => $versions[1]->id,
            'right_version_id' => $versions[0]->id,
        ]))
        ->assertOk()
        ->assertSee('Comparateur de versions du planning')
        ->assertSee('Diff metadonnees du planning')
        ->assertSee('Seances')
        ->assertSee('Modifies');
});

test('advanced publication workflow clones published timetable into draft and archives previous publication on publish', function () {
    $tenant = Tenant::factory()->create();
    $user = ttv2Admin($tenant);
    $fx = ttv2Fixture($tenant);

    TimetableEntry::create([
        'tenant_id' => $tenant->id,
        'timetable_id' => $fx['timetable']->id,
        'day_of_week' => 1,
        'time_slot_id' => $fx['slot1']->id,
        'start_time' => '08:00',
        'end_time' => '09:00',
        'classe_id' => $fx['classe']->id,
        'enseignant_id' => $fx['enseignant']->id,
        'salle_id' => $fx['salle']->id,
        'matiere_id' => $fx['matiere']->id,
        'status' => 'draft',
    ]);

    $this->actingAs($user)
        ->post(route('timetables.publish', $fx['timetable']))
        ->assertRedirect();

    $source = $fx['timetable']->fresh();
    expect($source->status)->toBe('published');

    $this->actingAs($user)
        ->post(route('timetables.clone-draft', $source))
        ->assertRedirect();

    $draft = Timetable::query()->where('based_on_timetable_id', $source->id)->latest('id')->first();
    expect($draft)->not->toBeNull();
    expect($draft->status)->toBe('draft');
    expect($draft->entries()->count())->toBe($source->entries()->count());

    $this->actingAs($user)
        ->post(route('timetables.publish', $draft))
        ->assertRedirect(route('timetables.show', $draft));

    $source->refresh();
    $draft->refresh();

    expect($source->status)->toBe('archived');
    expect($source->superseded_by_timetable_id)->toBe($draft->id);
    expect($draft->status)->toBe('published');
    expect($draft->published_revision)->toBeGreaterThanOrEqual(1);

    $this->assertDatabaseHas('timetable_versions', [
        'timetable_id' => $draft->id,
        'event_type' => 'timetable.draft_cloned',
    ]);
});
