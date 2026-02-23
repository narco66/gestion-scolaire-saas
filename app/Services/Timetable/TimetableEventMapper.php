<?php

namespace App\Services\Timetable;

use App\Models\TimetableException;
use App\Models\TimetableReplacement;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TimetableEventMapper
{
    private const DAY_MAP = [
        'lundi' => 1,
        'mardi' => 2,
        'mercredi' => 3,
        'jeudi' => 4,
        'vendredi' => 5,
        'samedi' => 6,
        'dimanche' => 7,
    ];

    public function map(array $dataset, array $filters): array
    {
        $events = [];
        $rangeStart = $dataset['range']['start']->copy();
        $rangeEnd = $dataset['range']['end']->copy();

        if (($dataset['source'] ?? 'v2') === 'v2') {
            $events = array_merge(
                $this->mapV2Entries($dataset, $filters, $rangeStart, $rangeEnd),
                $this->mapExceptionsAsEvents($dataset, $filters, $rangeStart, $rangeEnd)
            );
        } else {
            $events = $this->mapLegacyEntries($dataset, $filters, $rangeStart, $rangeEnd);
        }

        return $this->markConflicts($events);
    }

    private function mapV2Entries(array $dataset, array $filters, Carbon $rangeStart, Carbon $rangeEnd): array
    {
        $entries = $dataset['entries'] instanceof Collection ? $dataset['entries'] : collect($dataset['entries']);
        $replacementsByKey = ($dataset['replacements'] instanceof Collection ? $dataset['replacements'] : collect($dataset['replacements']))
            ->groupBy(fn (TimetableReplacement $r) => $r->timetable_entry_id.'|'.$r->replacement_date->toDateString());
        $exceptions = $dataset['exceptions'] instanceof Collection ? $dataset['exceptions'] : collect($dataset['exceptions']);

        $days = $this->datesInRange($rangeStart, $rangeEnd);
        $events = [];

        foreach ($days as $date) {
            $isoDay = (int) $date->isoWeekday();

            foreach ($entries->where('day_of_week', $isoDay) as $entry) {
                $replacement = $replacementsByKey
                    ->get($entry->id.'|'.$date->toDateString(), collect())
                    ->sortByDesc('id')
                    ->first();

                $effectiveTeacher = $replacement?->replacementTeacher ?? $entry->enseignant;
                $effectiveRoom = $replacement?->replacementRoom ?? $entry->salle;
                $effectiveSubject = $replacement?->replacementSubject ?? $entry->matiere;
                $effectiveStart = substr((string) ($replacement?->start_time ?? $entry->start_time), 0, 5);
                $effectiveEnd = substr((string) ($replacement?->end_time ?? $entry->end_time), 0, 5);

                $eventStart = Carbon::parse($date->toDateString().' '.$effectiveStart);
                $eventEnd = Carbon::parse($date->toDateString().' '.$effectiveEnd);
                if ($eventEnd->lte($eventStart)) {
                    continue;
                }

                $entryExceptions = $exceptions
                    ->filter(fn (TimetableException $ex) => $ex->exception_date?->toDateString() === $date->toDateString())
                    ->filter(fn (TimetableException $ex) => $this->exceptionAppliesToEntry($ex, $entry, $replacement))
                    ->filter(fn (TimetableException $ex) => $this->exceptionOverlaps($ex, $effectiveStart, $effectiveEnd))
                    ->values();

                $subjectName = $effectiveSubject?->nom ?? $entry->subject_label ?? 'Matiere';
                $teacherName = trim((string) (($effectiveTeacher?->nom ?? '').' '.($effectiveTeacher?->prenom ?? '')));
                $roomName = (string) ($effectiveRoom?->nom ?? '');
                $className = (string) ($entry->classe?->nom ?? '');

                $title = $this->buildTitle($filters['view'] ?? 'class', $subjectName, $className);
                $subtitle = $this->buildSubtitle($filters['view'] ?? 'class', $teacherName, $roomName, $className);

                $tags = $entryExceptions->map(function (TimetableException $ex) {
                    return [
                        'type' => 'exception',
                        'label' => $ex->label,
                        'blocks' => (bool) $ex->blocks_scheduling,
                    ];
                })->values()->all();

                $events[] = [
                    'id' => 'entry-'.$entry->id.'-'.$date->format('Ymd'),
                    'title' => $title,
                    'start' => $eventStart->toIso8601String(),
                    'end' => $eventEnd->toIso8601String(),
                    'allDay' => false,
                    'classNames' => array_values(array_filter([
                        'tt-event',
                        'tt-status-'.($entry->status ?: 'draft'),
                        $replacement ? 'tt-replacement' : null,
                        $entryExceptions->contains(fn (TimetableException $ex) => $ex->blocks_scheduling) ? 'tt-blocked' : null,
                    ])),
                    'extendedProps' => [
                        'kind' => 'session',
                        'entry_id' => $entry->id,
                        'timetable_id' => $entry->timetable_id,
                        'day_of_week' => (int) $entry->day_of_week,
                        'time_slot_id' => $entry->time_slot_id,
                        'class_id' => $entry->classe_id,
                        'teacher_id' => $replacement?->replacement_enseignant_id ?: $entry->enseignant_id,
                        'room_id' => $replacement?->replacement_salle_id ?: $entry->salle_id,
                        'subject_id' => $replacement?->replacement_matiere_id ?: $entry->matiere_id,
                        'class_name' => $className,
                        'teacher_name' => $teacherName,
                        'room_name' => $roomName,
                        'subject_name' => $subjectName,
                        'subtitle' => $subtitle,
                        'status' => $entry->status,
                        'notes' => $entry->notes,
                        'group_label' => $entry->group_label,
                        'subject_label' => $entry->subject_label,
                        'recurrence_rule' => $entry->recurrence_rule,
                        'replacement_flag' => (bool) $replacement,
                        'replacement_id' => $replacement?->id,
                        'replacement_status' => $replacement?->status,
                        'replacement_reason' => $replacement?->reason,
                        'replacement_notes' => $replacement?->notes,
                        'cancelled_flag' => $entry->status === 'cancelled',
                        'conflict_flag' => false,
                        'conflict_types' => [],
                        'exception_tags' => $tags,
                        'exceptions_summary' => $entryExceptions->pluck('label')->implode(' | '),
                        'source' => 'v2',
                    ],
                ];
            }
        }

        return $events;
    }

    private function mapLegacyEntries(array $dataset, array $filters, Carbon $rangeStart, Carbon $rangeEnd): array
    {
        $legacyRows = $dataset['legacy'] instanceof Collection ? $dataset['legacy'] : collect($dataset['legacy']);
        $days = $this->datesInRange($rangeStart, $rangeEnd);
        $events = [];

        foreach ($days as $date) {
            $isoDay = (int) $date->isoWeekday();
            foreach ($legacyRows as $row) {
                $rowDay = self::DAY_MAP[mb_strtolower((string) $row->jour)] ?? null;
                if ($rowDay !== $isoDay) {
                    continue;
                }

                $startTime = substr((string) $row->heure_debut, 0, 5);
                $endTime = substr((string) $row->heure_fin, 0, 5);
                $eventStart = Carbon::parse($date->toDateString().' '.$startTime);
                $eventEnd = Carbon::parse($date->toDateString().' '.$endTime);
                if ($eventEnd->lte($eventStart)) {
                    continue;
                }

                $teacherName = trim((string) (($row->enseignant?->nom ?? '').' '.($row->enseignant?->prenom ?? '')));
                $roomName = (string) ($row->salle?->nom ?? '');
                $className = (string) ($row->classe?->nom ?? '');
                $subjectName = (string) ($row->matiere ?? 'Matiere');

                $events[] = [
                    'id' => 'legacy-'.$row->id.'-'.$date->format('Ymd'),
                    'title' => $this->buildTitle($filters['view'] ?? 'class', $subjectName, $className),
                    'start' => $eventStart->toIso8601String(),
                    'end' => $eventEnd->toIso8601String(),
                    'allDay' => false,
                    'classNames' => ['tt-event', 'tt-legacy'],
                    'extendedProps' => [
                        'kind' => 'session',
                        'entry_id' => null,
                        'legacy_id' => $row->id,
                        'timetable_id' => null,
                        'class_id' => $row->classe_id,
                        'teacher_id' => $row->enseignant_id,
                        'room_id' => $row->salle_id,
                        'subject_id' => null,
                        'class_name' => $className,
                        'teacher_name' => $teacherName,
                        'room_name' => $roomName,
                        'subject_name' => $subjectName,
                        'subtitle' => $this->buildSubtitle($filters['view'] ?? 'class', $teacherName, $roomName, $className),
                        'status' => 'legacy',
                        'notes' => $row->remarques,
                        'group_label' => null,
                        'replacement_flag' => false,
                        'replacement_reason' => null,
                        'cancelled_flag' => false,
                        'conflict_flag' => false,
                        'conflict_types' => [],
                        'exception_tags' => [],
                        'exceptions_summary' => '',
                        'source' => 'legacy',
                    ],
                ];
            }
        }

        return $events;
    }

    private function mapExceptionsAsEvents(array $dataset, array $filters, Carbon $rangeStart, Carbon $rangeEnd): array
    {
        $exceptions = $dataset['exceptions'] instanceof Collection ? $dataset['exceptions'] : collect($dataset['exceptions']);
        $entries = $dataset['entries'] instanceof Collection ? $dataset['entries'] : collect($dataset['entries']);

        return $exceptions->filter(function (TimetableException $ex) use ($rangeStart, $rangeEnd, $filters, $entries) {
            if (! $ex->exception_date) {
                return false;
            }
            if ($ex->exception_date->lt($rangeStart) || $ex->exception_date->gte($rangeEnd)) {
                return false;
            }
            return $this->exceptionMatchesScopeFilters($ex, $filters, $entries);
        })->map(function (TimetableException $ex) {
            $isAllDay = ! $ex->start_time || ! $ex->end_time;
            $date = $ex->exception_date->toDateString();

            $start = $isAllDay
                ? $ex->exception_date->copy()->startOfDay()
                : Carbon::parse($date.' '.substr((string) $ex->start_time, 0, 5));
            $end = $isAllDay
                ? $ex->exception_date->copy()->addDay()->startOfDay()
                : Carbon::parse($date.' '.substr((string) $ex->end_time, 0, 5));

            return [
                'id' => 'exception-'.$ex->id,
                'title' => 'Exception: '.$ex->label,
                'start' => $start->toIso8601String(),
                'end' => $end->toIso8601String(),
                'allDay' => $isAllDay,
                'display' => $ex->blocks_scheduling ? 'background' : 'auto',
                'classNames' => array_values(array_filter([
                    'tt-exception',
                    $ex->blocks_scheduling ? 'tt-exception-block' : 'tt-exception-info',
                    $isAllDay ? 'tt-exception-day' : null,
                ])),
                'extendedProps' => [
                    'kind' => 'exception',
                    'status' => $ex->status,
                    'label' => $ex->label,
                    'type' => $ex->type,
                    'notes' => $ex->notes,
                    'blocks_scheduling' => (bool) $ex->blocks_scheduling,
                    'scope' => $ex->scope,
                    'class_name' => $ex->classe?->nom,
                    'teacher_name' => $ex->enseignant ? trim(($ex->enseignant->nom ?? '').' '.($ex->enseignant->prenom ?? '')) : null,
                    'room_name' => $ex->salle?->nom,
                    'conflict_flag' => false,
                    'source' => 'v2',
                ],
            ];
        })->values()->all();
    }

    private function datesInRange(Carbon $start, Carbon $endExclusive): array
    {
        $dates = [];
        $cursor = $start->copy();
        while ($cursor->lt($endExclusive)) {
            $dates[] = $cursor->copy();
            $cursor->addDay();
        }

        return $dates;
    }

    private function buildTitle(string $scope, string $subjectName, string $className): string
    {
        if ($scope === 'class' || $className === '') {
            return $subjectName;
        }

        return $subjectName.' - '.$className;
    }

    private function buildSubtitle(string $scope, string $teacherName, string $roomName, string $className): string
    {
        $parts = [];
        if ($scope !== 'teacher' && $teacherName !== '') {
            $parts[] = $teacherName;
        }
        if ($scope !== 'room' && $roomName !== '') {
            $parts[] = $roomName;
        }
        if ($scope !== 'class' && $className !== '') {
            $parts[] = $className;
        }

        return implode(' | ', array_values(array_unique($parts)));
    }

    private function exceptionAppliesToEntry(TimetableException $exception, $entry, ?TimetableReplacement $replacement): bool
    {
        return match ($exception->scope) {
            'all' => true,
            'class' => (int) $exception->classe_id === (int) $entry->classe_id,
            'teacher' => (int) $exception->enseignant_id === (int) ($replacement?->replacement_enseignant_id ?: $entry->enseignant_id),
            'room' => (int) $exception->salle_id === (int) ($replacement?->replacement_salle_id ?: $entry->salle_id),
            default => false,
        };
    }

    private function exceptionMatchesScopeFilters(TimetableException $exception, array $filters, Collection $entries): bool
    {
        if (! empty($filters['classe_id']) && ! in_array($exception->scope, ['all', 'class'], true)) {
            return false;
        }
        if (! empty($filters['classe_id']) && $exception->scope === 'class' && (int) $exception->classe_id !== (int) $filters['classe_id']) {
            return false;
        }
        if (! empty($filters['enseignant_id']) && ! in_array($exception->scope, ['all', 'teacher'], true)) {
            return false;
        }
        if (! empty($filters['enseignant_id']) && $exception->scope === 'teacher' && (int) $exception->enseignant_id !== (int) $filters['enseignant_id']) {
            return false;
        }
        if (! empty($filters['salle_id']) && ! in_array($exception->scope, ['all', 'room'], true)) {
            return false;
        }
        if (! empty($filters['salle_id']) && $exception->scope === 'room' && (int) $exception->salle_id !== (int) $filters['salle_id']) {
            return false;
        }

        if (($filters['view'] ?? 'class') === 'all') {
            return true;
        }

        if ($exception->scope === 'all') {
            return true;
        }

        // Fallback: if no direct filter selected, include exceptions that match at least one currently loaded entry.
        if ($entries->isEmpty()) {
            return true;
        }

        return $entries->contains(function ($entry) use ($exception) {
            return match ($exception->scope) {
                'class' => (int) $entry->classe_id === (int) $exception->classe_id,
                'teacher' => (int) $entry->enseignant_id === (int) $exception->enseignant_id,
                'room' => (int) $entry->salle_id === (int) $exception->salle_id,
                default => false,
            };
        });
    }

    private function exceptionOverlaps(TimetableException $exception, string $start, string $end): bool
    {
        if (! $exception->start_time || ! $exception->end_time) {
            return true;
        }

        $exStart = substr((string) $exception->start_time, 0, 5);
        $exEnd = substr((string) $exception->end_time, 0, 5);
        return $exStart < $end && $exEnd > $start;
    }

    private function markConflicts(array $events): array
    {
        $sessionIndexes = [];
        foreach ($events as $idx => $event) {
            if (($event['extendedProps']['kind'] ?? null) !== 'session') {
                continue;
            }
            $sessionIndexes[] = $idx;
        }

        for ($i = 0; $i < count($sessionIndexes); $i++) {
            for ($j = $i + 1; $j < count($sessionIndexes); $j++) {
                $aIdx = $sessionIndexes[$i];
                $bIdx = $sessionIndexes[$j];
                if (! $this->eventsOverlap($events[$aIdx], $events[$bIdx])) {
                    continue;
                }

                $types = [];
                if (($events[$aIdx]['extendedProps']['class_id'] ?? null) && ($events[$aIdx]['extendedProps']['class_id'] ?? null) === ($events[$bIdx]['extendedProps']['class_id'] ?? null)) {
                    $types[] = 'class';
                }
                if (($events[$aIdx]['extendedProps']['teacher_id'] ?? null) && ($events[$aIdx]['extendedProps']['teacher_id'] ?? null) === ($events[$bIdx]['extendedProps']['teacher_id'] ?? null)) {
                    $types[] = 'teacher';
                }
                if (($events[$aIdx]['extendedProps']['room_id'] ?? null) && ($events[$aIdx]['extendedProps']['room_id'] ?? null) === ($events[$bIdx]['extendedProps']['room_id'] ?? null)) {
                    $types[] = 'room';
                }

                if ($types === []) {
                    continue;
                }

                $this->applyConflictToEvent($events[$aIdx], $types);
                $this->applyConflictToEvent($events[$bIdx], $types);
            }
        }

        return array_values($events);
    }

    private function applyConflictToEvent(array &$event, array $types): void
    {
        $existing = $event['extendedProps']['conflict_types'] ?? [];
        $merged = array_values(array_unique(array_merge($existing, $types)));
        $event['extendedProps']['conflict_types'] = $merged;
        $event['extendedProps']['conflict_flag'] = true;

        $classes = $event['classNames'] ?? [];
        if (! in_array('tt-conflict', $classes, true)) {
            $classes[] = 'tt-conflict';
        }
        $event['classNames'] = $classes;
    }

    private function eventsOverlap(array $a, array $b): bool
    {
        $aStart = strtotime((string) ($a['start'] ?? ''));
        $aEnd = strtotime((string) ($a['end'] ?? ''));
        $bStart = strtotime((string) ($b['start'] ?? ''));
        $bEnd = strtotime((string) ($b['end'] ?? ''));

        return $aStart < $bEnd && $aEnd > $bStart;
    }
}
