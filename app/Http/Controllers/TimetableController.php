<?php

namespace App\Http\Controllers;

use App\Http\Requests\Timetable\StoreTimetableRequest;
use App\Models\AcademicPeriod;
use App\Models\SchoolYear;
use App\Models\Timetable;
use App\Models\TimetableVersion;
use App\Models\TimeSlot;
use Illuminate\Support\Collection;
use App\Services\TimetableVersioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TimetableController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Timetable::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $query = Timetable::query()
            ->forTenant($tenantId)
            ->with(['schoolYear', 'academicPeriod', 'basedOn', 'supersededBy'])
            ->withCount('entries')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $timetables = $query->paginate(20)->withQueryString();

        return view('timetables.index', compact('timetables'));
    }

    public function create()
    {
        $this->authorize('create', Timetable::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $schoolYears = SchoolYear::query()->where('tenant_id', $tenantId)->orderByDesc('is_active')->orderByDesc('start_date')->get();
        $periods = AcademicPeriod::query()->where('tenant_id', $tenantId)->orderByDesc('start_date')->get();
        $timeSlots = TimeSlot::query()->where('tenant_id', $tenantId)->orderBy('sort_order')->orderBy('start_time')->get();

        return view('timetables.create', compact('schoolYears', 'periods', 'timeSlots'));
    }

    public function store(StoreTimetableRequest $request): RedirectResponse
    {
        $this->authorize('create', Timetable::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $payload = $request->validated();

        $timetable = DB::transaction(function () use ($payload, $tenantId): Timetable {
            $timetable = Timetable::query()->create([
                'tenant_id' => $tenantId,
                'name' => $payload['name'],
                'school_year_id' => $payload['school_year_id'] ?? null,
                'academic_period_id' => $payload['academic_period_id'] ?? null,
                'week_pattern' => $payload['week_pattern'] ?? 'standard',
                'status' => $payload['status'] ?? 'draft',
                'use_time_slots' => (bool) ($payload['use_time_slots'] ?? true),
                'notes' => $payload['notes'] ?? null,
                'created_by_user_id' => Auth::id(),
                'published_by_user_id' => ($payload['status'] ?? 'draft') === 'published' ? Auth::id() : null,
                'published_at' => ($payload['status'] ?? 'draft') === 'published' ? now() : null,
            ]);

            // Auto-provision standard slots for tenant on first use.
            if (! TimeSlot::query()->where('tenant_id', $tenantId)->exists()) {
                $defaults = [
                    ['07:30', '08:30'],
                    ['08:30', '09:30'],
                    ['09:45', '10:45'],
                    ['10:45', '11:45'],
                    ['13:30', '14:30'],
                    ['14:30', '15:30'],
                    ['15:45', '16:45'],
                ];
                foreach ($defaults as $i => [$start, $end]) {
                    TimeSlot::query()->create([
                        'tenant_id' => $tenantId,
                        'label' => $start.'-'.$end,
                        'start_time' => $start,
                        'end_time' => $end,
                        'sort_order' => $i + 1,
                        'is_active' => true,
                    ]);
                }
            }

            return $timetable;
        });

        app(TimetableVersioningService::class)->snapshot(
            $timetable,
            'timetable.created',
            'Creation du planning'
        );

        return redirect()->route('timetables.show', $timetable)->with('success', 'Emploi du temps cree.');
    }

    public function show(Timetable $timetable)
    {
        $this->authorize('view', $timetable);

        $timetable->load(['schoolYear', 'academicPeriod', 'basedOn', 'supersededBy']);
        $recentVersions = $timetable->versions()
            ->with('creator')
            ->latest('id')
            ->limit(8)
            ->get();
        $entries = $timetable->entries()
            ->with(['classe', 'enseignant', 'salle', 'matiere', 'timeSlot'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
        $timetable->loadCount([
            'exceptions as exceptions_count' => fn ($q) => $q->where('status', 'active'),
            'replacements as replacements_count' => fn ($q) => $q->whereIn('status', ['planned', 'confirmed']),
        ]);

        $tenantId = (int) Auth::user()->tenant_id;
        $classes = \App\Models\Classe::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $teachers = \App\Models\Enseignant::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $rooms = \App\Models\Salle::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $subjects = \App\Models\Matiere::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $timeSlots = TimeSlot::query()->where('tenant_id', $tenantId)->where('is_active', true)->orderBy('sort_order')->orderBy('start_time')->get();

        return view('timetables.show', compact('timetable', 'entries', 'classes', 'teachers', 'rooms', 'subjects', 'timeSlots', 'recentVersions'));
    }

    public function cloneDraft(Timetable $timetable): RedirectResponse
    {
        $this->authorize('create', Timetable::class);
        $this->authorize('view', $timetable);

        $source = $timetable->load(['entries', 'exceptions']);

        $draft = DB::transaction(function () use ($source): Timetable {
            $draft = Timetable::query()->create([
                'tenant_id' => $source->tenant_id,
                'name' => $source->name.' (Brouillon)',
                'school_year_id' => $source->school_year_id,
                'academic_period_id' => $source->academic_period_id,
                'based_on_timetable_id' => $source->id,
                'week_pattern' => $source->week_pattern,
                'status' => 'draft',
                'use_time_slots' => (bool) $source->use_time_slots,
                'notes' => $source->notes,
                'created_by_user_id' => Auth::id(),
                'published_revision' => $source->published_revision,
            ]);

            foreach ($source->entries as $entry) {
                $draft->entries()->create([
                    'tenant_id' => $source->tenant_id,
                    'day_of_week' => $entry->day_of_week,
                    'start_time' => $entry->start_time,
                    'end_time' => $entry->end_time,
                    'time_slot_id' => $entry->time_slot_id,
                    'classe_id' => $entry->classe_id,
                    'enseignant_id' => $entry->enseignant_id,
                    'salle_id' => $entry->salle_id,
                    'matiere_id' => $entry->matiere_id,
                    'subject_label' => $entry->subject_label,
                    'group_label' => $entry->group_label,
                    'recurrence_rule' => $entry->recurrence_rule,
                    'status' => 'draft',
                    'notes' => $entry->notes,
                    'created_by_user_id' => Auth::id(),
                    'updated_by_user_id' => Auth::id(),
                ]);
            }

            // Clone uniquement les exceptions actives (pas les remplacements, qui sont des événements datés/historiques).
            foreach ($source->exceptions()->where('status', 'active')->get() as $exception) {
                $draft->exceptions()->create([
                    'tenant_id' => $source->tenant_id,
                    'exception_date' => $exception->exception_date,
                    'label' => $exception->label,
                    'type' => $exception->type,
                    'scope' => $exception->scope,
                    'classe_id' => $exception->classe_id,
                    'enseignant_id' => $exception->enseignant_id,
                    'salle_id' => $exception->salle_id,
                    'start_time' => $exception->start_time,
                    'end_time' => $exception->end_time,
                    'blocks_scheduling' => (bool) $exception->blocks_scheduling,
                    'status' => 'active',
                    'notes' => $exception->notes,
                ]);
            }

            return $draft;
        });

        Cache::increment('timetable:grid:version:'.$draft->id);
        app(TimetableVersioningService::class)->snapshot(
            $draft,
            'timetable.draft_cloned',
            'Clonage brouillon depuis planning',
            ['source_timetable_id' => $source->id]
        );

        return redirect()->route('timetables.show', $draft)->with('success', 'Brouillon cree a partir du planning source.');
    }

    public function compareVersions(Request $request, Timetable $timetable)
    {
        $this->authorize('view', $timetable);

        $versions = $timetable->versions()->with('creator')->orderByDesc('version_no')->get();
        abort_if($versions->count() < 2, 404);

        $leftId = (int) $request->input('left_version_id', (int) optional($versions->get(1))->id);
        $rightId = (int) $request->input('right_version_id', (int) optional($versions->first())->id);

        $left = $versions->firstWhere('id', $leftId) ?? $versions->get(1);
        $right = $versions->firstWhere('id', $rightId) ?? $versions->first();

        if (! $left || ! $right) {
            abort(404);
        }

        $diff = $this->buildSnapshotDiff($left->snapshot ?? [], $right->snapshot ?? []);

        return view('timetables.versions_compare', compact('timetable', 'versions', 'left', 'right', 'diff'));
    }

    public function publish(Timetable $timetable): RedirectResponse
    {
        $this->authorize('publishTimetable', $timetable);

        DB::transaction(function () use ($timetable): void {
            $archivedIds = [];

            $scopeQuery = Timetable::query()
                ->where('tenant_id', $timetable->tenant_id)
                ->where('status', 'published')
                ->whereKeyNot($timetable->id)
                ->where('school_year_id', $timetable->school_year_id)
                ->where('academic_period_id', $timetable->academic_period_id)
                ->where('week_pattern', $timetable->week_pattern)
                ->where('name', 'like', preg_replace('/\s+\(Brouillon\)$/u', '', $timetable->name).'%');

            $toArchive = $scopeQuery->lockForUpdate()->get();
            foreach ($toArchive as $published) {
                $published->update([
                    'status' => 'archived',
                    'superseded_by_timetable_id' => $timetable->id,
                ]);
                $archivedIds[] = $published->id;
            }

            $nextRevision = (int) Timetable::query()
                ->where('tenant_id', $timetable->tenant_id)
                ->where('school_year_id', $timetable->school_year_id)
                ->where('academic_period_id', $timetable->academic_period_id)
                ->where('week_pattern', $timetable->week_pattern)
                ->max('published_revision') + 1;

            $timetable->entries()->where('status', 'draft')->update(['status' => 'published']);
            $timetable->update([
                'status' => 'published',
                'published_by_user_id' => Auth::id(),
                'published_at' => now(),
                'published_revision' => $nextRevision,
            ]);

            $timetable->setRelation('archived_ids_for_publish', collect($archivedIds));
        });

        Cache::increment('timetable:grid:version:'.$timetable->id);
        app(TimetableVersioningService::class)->snapshot(
            $timetable,
            'timetable.published',
            'Publication du planning',
            ['archived_timetables' => ($timetable->getRelation('archived_ids_for_publish')?->all() ?? [])]
        );

        return redirect()->route('timetables.show', $timetable)->with('success', 'Emploi du temps publie.');
    }

    private function buildSnapshotDiff(array $left, array $right): array
    {
        return [
            'timetable_meta' => $this->diffAssoc(
                (array) ($left['timetable'] ?? []),
                (array) ($right['timetable'] ?? []),
                ['id', 'tenant_id']
            ),
            'entries' => $this->diffEntityList((array) ($left['entries'] ?? []), (array) ($right['entries'] ?? [])),
            'exceptions' => $this->diffEntityList((array) ($left['exceptions'] ?? []), (array) ($right['exceptions'] ?? [])),
            'replacements' => $this->diffEntityList((array) ($left['replacements'] ?? []), (array) ($right['replacements'] ?? [])),
        ];
    }

    private function diffEntityList(array $leftRows, array $rightRows): array
    {
        $leftById = collect($leftRows)->keyBy(fn ($r) => (string) ($r['id'] ?? uniqid('l', true)));
        $rightById = collect($rightRows)->keyBy(fn ($r) => (string) ($r['id'] ?? uniqid('r', true)));

        $allIds = $leftById->keys()->merge($rightById->keys())->unique()->values();
        $added = [];
        $removed = [];
        $changed = [];

        foreach ($allIds as $id) {
            $l = $leftById->get($id);
            $r = $rightById->get($id);

            if ($l === null && $r !== null) {
                $added[] = $r;
                continue;
            }
            if ($l !== null && $r === null) {
                $removed[] = $l;
                continue;
            }

            $fieldChanges = $this->diffAssoc((array) $l, (array) $r, ['id']);
            if ($fieldChanges !== []) {
                $changed[] = [
                    'id' => $id,
                    'before' => $l,
                    'after' => $r,
                    'changes' => $fieldChanges,
                ];
            }
        }

        return compact('added', 'removed', 'changed');
    }

    private function diffAssoc(array $left, array $right, array $ignoreKeys = []): array
    {
        $changes = [];
        $keys = collect(array_keys($left))->merge(array_keys($right))->unique();

        foreach ($keys as $key) {
            if (in_array((string) $key, $ignoreKeys, true)) {
                continue;
            }
            $lv = $left[$key] ?? null;
            $rv = $right[$key] ?? null;
            if ($lv !== $rv) {
                $changes[(string) $key] = ['before' => $lv, 'after' => $rv];
            }
        }

        return $changes;
    }
}
