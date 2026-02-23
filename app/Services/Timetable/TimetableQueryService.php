<?php

namespace App\Services\Timetable;

use App\Models\AcademicPeriod;
use App\Models\Classe;
use App\Models\EmploiDuTemps;
use App\Models\Enseignant;
use App\Models\Matiere;
use App\Models\Salle;
use App\Models\SchoolYear;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Models\TimetableException;
use App\Models\TimetableReplacement;
use App\Models\TimeSlot;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class TimetableQueryService
{
    public function normalizeFilters(User $user, array $filters): array
    {
        $tenantId = (int) $user->tenant_id;
        $scope = $filters['view'] ?? 'class';
        $calendarView = $filters['calendar_view'] ?? 'timeGridWeek';
        $weekDate = $this->resolveWeekDate($filters);

        $normalized = [
            'tenant_id' => $tenantId,
            'view' => in_array($scope, ['class', 'teacher', 'room', 'all'], true) ? $scope : 'class',
            'calendar_view' => in_array($calendarView, ['timeGridWeek', 'timeGridDay', 'dayGridMonth'], true) ? $calendarView : 'timeGridWeek',
            'week' => $weekDate->toDateString(),
            'start' => $filters['start'] ?? null,
            'end' => $filters['end'] ?? null,
            'timetable_id' => $this->nullableInt($filters['timetable_id'] ?? null),
            'school_year_id' => $this->nullableInt($filters['school_year_id'] ?? null),
            'academic_period_id' => $this->nullableInt($filters['academic_period_id'] ?? null),
            'classe_id' => $this->nullableInt($filters['classe_id'] ?? null),
            'salle_id' => $this->nullableInt($filters['salle_id'] ?? null),
            'enseignant_id' => $this->nullableInt($filters['enseignant_id'] ?? null),
            'matiere_id' => $this->nullableInt($filters['matiere_id'] ?? null),
            'week_pattern' => $filters['week_pattern'] ?? null,
            'status' => $filters['status'] ?? null,
        ];

        if ($user->hasAnyRole(['enseignant'])) {
            $teacher = Enseignant::query()
                ->where('tenant_id', $tenantId)
                ->where(function ($query) use ($user): void {
                    $query->where('email', $user->email);
                    if (! empty($user->legacy_utilisateur_id)) {
                        $query->orWhere('utilisateur_id', (int) $user->legacy_utilisateur_id);
                    }
                })
                ->orderBy('id')
                ->first();

            if ($teacher) {
                $normalized['enseignant_id'] = $teacher->id;
                if ($normalized['view'] === 'all') {
                    $normalized['view'] = 'teacher';
                }
            }
        }

        return $normalized;
    }

    public function calendarFilterOptions(User $user, array $filters): array
    {
        $tenantId = (int) $user->tenant_id;

        $schoolYears = SchoolYear::query()
            ->where('tenant_id', $tenantId)
            ->orderByDesc('start_date')
            ->get();

        $periodsQuery = AcademicPeriod::query()
            ->where('tenant_id', $tenantId)
            ->with('schoolYear')
            ->orderByDesc('start_date');
        if (! empty($filters['school_year_id'])) {
            $periodsQuery->where('school_year_id', (int) $filters['school_year_id']);
        }
        $periods = $periodsQuery->get();

        $timetablesQuery = Timetable::query()
            ->forTenant($tenantId)
            ->with(['schoolYear', 'academicPeriod'])
            ->orderByRaw("CASE status WHEN 'published' THEN 0 WHEN 'draft' THEN 1 WHEN 'archived' THEN 2 ELSE 3 END")
            ->orderByDesc('id');
        if (! empty($filters['school_year_id'])) {
            $timetablesQuery->where('school_year_id', (int) $filters['school_year_id']);
        }
        if (! empty($filters['academic_period_id'])) {
            $timetablesQuery->where('academic_period_id', (int) $filters['academic_period_id']);
        }
        if (! empty($filters['week_pattern'])) {
            $timetablesQuery->where('week_pattern', $filters['week_pattern']);
        }
        $timetables = $timetablesQuery->get();

        $classes = Classe::query()->where('tenant_id', $tenantId)->orderBy('niveau')->orderBy('nom')->get();
        $rooms = Salle::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $teachers = Enseignant::query()->where('tenant_id', $tenantId)->orderBy('nom')->orderBy('prenom')->get();
        if ($user->hasAnyRole(['enseignant']) && ! empty($filters['enseignant_id'])) {
            $teachers = $teachers->where('id', (int) $filters['enseignant_id'])->values();
        }
        $matieres = Matiere::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $timeSlots = TimeSlot::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->get();

        return [
            'schoolYears' => $schoolYears,
            'periods' => $periods,
            'timetables' => $timetables,
            'classes' => $classes,
            'rooms' => $rooms,
            'teachers' => $teachers,
            'matieres' => $matieres,
            'timeSlots' => $timeSlots,
            'slotMinTime' => $timeSlots->first()?->start_time ? substr((string) $timeSlots->first()->start_time, 0, 5) : '07:00',
            'slotMaxTime' => $timeSlots->last()?->end_time ? substr((string) $timeSlots->last()->end_time, 0, 5) : '19:00',
        ];
    }

    public function calendarDataset(User $user, array $filters): array
    {
        $tenantId = (int) $user->tenant_id;
        [$start, $endExclusive] = $this->resolveRange($filters);
        $selectedTimetable = $this->resolveTimetable($tenantId, $filters);

        $version = $selectedTimetable ? (int) Cache::get('timetable:grid:version:'.$selectedTimetable->id, 1) : 1;
        $cacheKey = implode(':', [
            'timetable', 'calendar', 'events', 'v'.$version,
            'tenant'.$tenantId,
            'tt'.($selectedTimetable?->id ?? 0),
            md5(json_encode([
                'view' => $filters['view'] ?? 'class',
                'start' => $start->toDateString(),
                'end' => $endExclusive->toDateString(),
                'classe_id' => $filters['classe_id'] ?? null,
                'salle_id' => $filters['salle_id'] ?? null,
                'enseignant_id' => $filters['enseignant_id'] ?? null,
                'matiere_id' => $filters['matiere_id'] ?? null,
                'status' => $filters['status'] ?? null,
            ])),
        ]);

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($tenantId, $filters, $start, $endExclusive, $selectedTimetable) {
            $entries = collect();
            $replacements = collect();
            $exceptions = collect();
            $legacyRows = collect();

            if ($selectedTimetable) {
                $entriesQuery = TimetableEntry::query()
                    ->where('tenant_id', $tenantId)
                    ->where('timetable_id', $selectedTimetable->id)
                    ->with(['classe', 'enseignant', 'salle', 'matiere', 'timeSlot'])
                    ->orderBy('day_of_week')
                    ->orderBy('start_time');

                $this->applyEntryFilters($entriesQuery, $filters);
                $entries = $entriesQuery->get();

                $replacementsQuery = TimetableReplacement::query()
                    ->forTenant($tenantId)
                    ->active()
                    ->where('timetable_id', $selectedTimetable->id)
                    ->whereDate('replacement_date', '>=', $start->toDateString())
                    ->whereDate('replacement_date', '<', $endExclusive->toDateString())
                    ->with(['timetableEntry', 'replacementTeacher', 'replacementRoom', 'replacementSubject']);

                if ($entries->isNotEmpty()) {
                    $replacementsQuery->whereIn('timetable_entry_id', $entries->pluck('id'));
                }
                $replacements = $replacementsQuery->get();

                $exceptionsQuery = TimetableException::query()
                    ->forTenant($tenantId)
                    ->active()
                    ->with(['classe', 'enseignant', 'salle'])
                    ->whereDate('exception_date', '>=', $start->toDateString())
                    ->whereDate('exception_date', '<', $endExclusive->toDateString())
                    ->where(function ($query) use ($selectedTimetable): void {
                        $query->whereNull('timetable_id')
                            ->orWhere('timetable_id', $selectedTimetable->id);
                    });

                $exceptions = $exceptionsQuery->get();
            }

            if ($entries->isEmpty()) {
                $legacyQuery = EmploiDuTemps::query()
                    ->where('tenant_id', $tenantId)
                    ->with(['classe', 'enseignant', 'salle'])
                    ->orderBy('jour')
                    ->orderBy('heure_debut');

                if (! empty($filters['classe_id'])) {
                    $legacyQuery->where('classe_id', (int) $filters['classe_id']);
                }
                if (! empty($filters['salle_id'])) {
                    $legacyQuery->where('salle_id', (int) $filters['salle_id']);
                }
                if (! empty($filters['enseignant_id'])) {
                    $legacyQuery->where('enseignant_id', (int) $filters['enseignant_id']);
                }
                if (! empty($filters['matiere_id'])) {
                    $matiere = Matiere::query()->where('tenant_id', $tenantId)->find($filters['matiere_id']);
                    if ($matiere) {
                        $legacyQuery->where('matiere', $matiere->nom);
                    }
                }

                $legacyRows = $legacyQuery->get();
            }

            return [
                'tenant_id' => $tenantId,
                'filters' => $filters,
                'range' => ['start' => $start, 'end' => $endExclusive],
                'timetable' => $selectedTimetable,
                'entries' => $entries,
                'replacements' => $replacements,
                'exceptions' => $exceptions,
                'legacy' => $legacyRows,
                'source' => $entries->isNotEmpty() ? 'v2' : 'legacy',
            ];
        });
    }

    private function applyEntryFilters($query, array $filters): void
    {
        if (! empty($filters['classe_id'])) {
            $query->where('classe_id', (int) $filters['classe_id']);
        }
        if (! empty($filters['salle_id'])) {
            $query->where('salle_id', (int) $filters['salle_id']);
        }
        if (! empty($filters['enseignant_id'])) {
            $query->where('enseignant_id', (int) $filters['enseignant_id']);
        }
        if (! empty($filters['matiere_id'])) {
            $query->where('matiere_id', (int) $filters['matiere_id']);
        }
        if (! empty($filters['status']) && $filters['status'] !== 'legacy') {
            $query->where('status', $filters['status']);
        }
    }

    private function resolveTimetable(int $tenantId, array $filters): ?Timetable
    {
        $query = Timetable::query()->forTenant($tenantId)->with(['schoolYear', 'academicPeriod']);

        if (! empty($filters['school_year_id'])) {
            $query->where('school_year_id', (int) $filters['school_year_id']);
        }
        if (! empty($filters['academic_period_id'])) {
            $query->where('academic_period_id', (int) $filters['academic_period_id']);
        }
        if (! empty($filters['week_pattern'])) {
            $query->where('week_pattern', $filters['week_pattern']);
        }

        if (! empty($filters['timetable_id'])) {
            return (clone $query)->whereKey((int) $filters['timetable_id'])->first();
        }

        return (clone $query)->where('status', 'published')->latest('id')->first()
            ?? (clone $query)->latest('id')->first();
    }

    private function resolveRange(array $filters): array
    {
        if (! empty($filters['start']) && ! empty($filters['end'])) {
            $start = Carbon::parse((string) $filters['start'])->startOfDay();
            $end = Carbon::parse((string) $filters['end'])->startOfDay();
            if ($end->lte($start)) {
                $end = (clone $start)->addWeek();
            }
            return [$start, $end];
        }

        $week = ! empty($filters['week'])
            ? Carbon::parse((string) $filters['week'])->startOfDay()
            : now()->startOfDay();

        $start = $week->copy()->startOfWeek(Carbon::MONDAY);
        $view = $filters['calendar_view'] ?? 'timeGridWeek';
        $end = match ($view) {
            'timeGridDay' => $start->copy()->addDay(),
            'dayGridMonth' => $start->copy()->endOfMonth()->addDay()->startOfDay(),
            default => $start->copy()->addWeek(),
        };

        return [$start, $end];
    }

    private function resolveWeekDate(array $filters): Carbon
    {
        if (! empty($filters['week'])) {
            return Carbon::parse((string) $filters['week'])->startOfWeek(Carbon::MONDAY);
        }

        if (! empty($filters['start'])) {
            return Carbon::parse((string) $filters['start'])->startOfWeek(Carbon::MONDAY);
        }

        return now()->startOfWeek(Carbon::MONDAY);
    }

    private function nullableInt($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
