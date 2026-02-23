<?php

namespace App\Services;

use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Models\TimetableException;
use App\Models\TimetableReplacement;
use App\Models\TimeSlot;
use Illuminate\Support\Collection;

class TimetableConflictService
{
    public function detectConflicts(array $payload, ?TimetableEntry $ignore = null): array
    {
        $tenantId = (int) ($payload['tenant_id'] ?? 0);
        $day = (int) ($payload['day_of_week'] ?? 0);
        $start = (string) ($payload['start_time'] ?? '');
        $end = (string) ($payload['end_time'] ?? '');

        if ($tenantId <= 0 || $day < 1 || $day > 7 || $start === '' || $end === '') {
            return [];
        }

        $query = TimetableEntry::query()
            ->where('tenant_id', $tenantId)
            ->where('day_of_week', $day)
            ->where('status', '!=', 'cancelled')
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start);

        if ($ignore) {
            $query->whereKeyNot($ignore->id);
        }

        $conflicts = [];

        if (! empty($payload['classe_id'])) {
            $classConflict = (clone $query)->where('classe_id', (int) $payload['classe_id'])->with('classe')->first();
            if ($classConflict) {
                $conflicts['classe'] = $classConflict;
            }
        }
        if (! empty($payload['enseignant_id'])) {
            $teacherConflict = (clone $query)->where('enseignant_id', (int) $payload['enseignant_id'])->with('enseignant')->first();
            if ($teacherConflict) {
                $conflicts['enseignant'] = $teacherConflict;
            }
        }
        if (! empty($payload['salle_id'])) {
            $roomConflict = (clone $query)->where('salle_id', (int) $payload['salle_id'])->with('salle')->first();
            if ($roomConflict) {
                $conflicts['salle'] = $roomConflict;
            }
        }

        if (! empty($payload['timetable_id'])) {
            $timetable = Timetable::query()->find((int) $payload['timetable_id']);
            if ($timetable) {
                $outside = $this->outsideActiveWindow($timetable, $payload);
                if ($outside) {
                    $conflicts['calendar'] = $outside;
                }

                $exception = $this->blockedByCalendarException($timetable, $payload);
                if ($exception) {
                    $conflicts['calendar_exception'] = $exception;
                }
            }
        }

        if (! empty($payload['time_slot_id'])) {
            $slotConflict = $this->misalignedTimeSlot($payload);
            if ($slotConflict !== null) {
                $conflicts['time_slot_alignment'] = $slotConflict;
            }
        }

        if (! empty($payload['entry_date'])) {
            $replacementConflicts = $this->replacementOccupancyConflicts($payload, $ignore);
            $conflicts = array_merge($conflicts, $replacementConflicts);
        }

        return $conflicts;
    }

    public function conflictMessages(array $conflicts): array
    {
        $messages = [];
        if (isset($conflicts['classe']) && $conflicts['classe'] instanceof TimetableEntry) {
            $messages[] = 'Conflit classe: une seance existe deja sur ce creneau.';
        }
        if (isset($conflicts['enseignant']) && $conflicts['enseignant'] instanceof TimetableEntry) {
            $messages[] = 'Conflit enseignant: cet enseignant est deja occupe sur ce creneau.';
        }
        if (isset($conflicts['salle']) && $conflicts['salle'] instanceof TimetableEntry) {
            $messages[] = 'Conflit salle: cette salle est deja occupee sur ce creneau.';
        }
        if (isset($conflicts['calendar']) && is_string($conflicts['calendar'])) {
            $messages[] = $conflicts['calendar'];
        }
        if (isset($conflicts['calendar_exception']) && $conflicts['calendar_exception'] instanceof TimetableException) {
            $messages[] = 'Conflit calendrier: une exception bloque ce creneau ('.$conflicts['calendar_exception']->label.').';
        }
        if (isset($conflicts['time_slot_alignment']) && is_string($conflicts['time_slot_alignment'])) {
            $messages[] = $conflicts['time_slot_alignment'];
        }
        if (isset($conflicts['replacement_enseignant']) && $conflicts['replacement_enseignant'] instanceof TimetableReplacement) {
            $messages[] = 'Conflit remplacement: enseignant deja mobilise sur une autre seance remplacee a cette date.';
        }
        if (isset($conflicts['replacement_salle']) && $conflicts['replacement_salle'] instanceof TimetableReplacement) {
            $messages[] = 'Conflit remplacement: salle deja utilisee par une autre seance remplacee a cette date.';
        }
        if (isset($conflicts['replacement_classe']) && $conflicts['replacement_classe'] instanceof TimetableReplacement) {
            $messages[] = 'Conflit remplacement: classe deja occupee par une autre seance remplacee a cette date.';
        }

        return $messages;
    }

    public function suggestFreeTimeSlots(array $payload, ?TimetableEntry $ignore = null): Collection
    {
        $tenantId = (int) ($payload['tenant_id'] ?? 0);
        $day = (int) ($payload['day_of_week'] ?? 0);

        if ($tenantId <= 0 || $day < 1 || $day > 7) {
            return collect();
        }

        return TimeSlot::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->get()
            ->filter(function (TimeSlot $slot) use ($payload, $tenantId, $day) {
                $testPayload = $payload;
                $testPayload['day_of_week'] = $day;
                $testPayload['start_time'] = substr((string) $slot->start_time, 0, 5);
                $testPayload['end_time'] = substr((string) $slot->end_time, 0, 5);
                $testPayload['time_slot_id'] = $slot->id;
                $testPayload['tenant_id'] = $tenantId;

                $conflicts = $this->detectConflicts($testPayload, $ignore);
                unset($conflicts['time_slot_alignment']); // by construction, aligned

                return count($conflicts) === 0;
            })
            ->values();
    }

    private function misalignedTimeSlot(array $payload): ?string
    {
        $slot = TimeSlot::query()
            ->where('tenant_id', (int) $payload['tenant_id'])
            ->find((int) $payload['time_slot_id']);

        if (! $slot) {
            return null;
        }

        $slotStart = substr((string) $slot->start_time, 0, 5);
        $slotEnd = substr((string) $slot->end_time, 0, 5);
        $start = substr((string) $payload['start_time'], 0, 5);
        $end = substr((string) $payload['end_time'], 0, 5);

        if ($slotStart !== $start || $slotEnd !== $end) {
            return "Le creneau doit etre aligne sur la plage horaire selectionnee ({$slotStart}-{$slotEnd}).";
        }

        return null;
    }

    private function outsideActiveWindow(Timetable $timetable, array $payload): ?string
    {
        if (! $timetable->academic_period_id && ! $timetable->school_year_id) {
            return null;
        }

        if (! empty($payload['entry_date'])) {
            $entryDate = (string) $payload['entry_date'];
            if ($timetable->academicPeriod && ($entryDate < $timetable->academicPeriod->start_date->toDateString() || $entryDate > $timetable->academicPeriod->end_date->toDateString())) {
                return 'La seance est hors de la periode academique active de cet emploi du temps.';
            }
            if ($timetable->schoolYear && ($entryDate < $timetable->schoolYear->start_date->toDateString() || $entryDate > $timetable->schoolYear->end_date->toDateString())) {
                return 'La seance est hors de l annee scolaire active de cet emploi du temps.';
            }
        }

        return null;
    }

    private function blockedByCalendarException(Timetable $timetable, array $payload): ?TimetableException
    {
        $entryDate = (string) ($payload['entry_date'] ?? '');
        if ($entryDate === '') {
            return null;
        }

        $query = TimetableException::query()
            ->forTenant((int) $payload['tenant_id'])
            ->active()
            ->where('blocks_scheduling', true)
            ->whereDate('exception_date', $entryDate)
            ->where(function ($q) use ($timetable) {
                $q->whereNull('timetable_id')
                    ->orWhere('timetable_id', $timetable->id);
            });

        $start = (string) ($payload['start_time'] ?? '');
        $end = (string) ($payload['end_time'] ?? '');

        $query->where(function ($q) use ($payload) {
            $q->where('scope', 'all');
            if (! empty($payload['classe_id'])) {
                $q->orWhere(function ($qq) use ($payload) {
                    $qq->where('scope', 'class')->where('classe_id', (int) $payload['classe_id']);
                });
            }
            if (! empty($payload['enseignant_id'])) {
                $q->orWhere(function ($qq) use ($payload) {
                    $qq->where('scope', 'teacher')->where('enseignant_id', (int) $payload['enseignant_id']);
                });
            }
            if (! empty($payload['salle_id'])) {
                $q->orWhere(function ($qq) use ($payload) {
                    $qq->where('scope', 'room')->where('salle_id', (int) $payload['salle_id']);
                });
            }
        });

        $query->where(function ($q) use ($start, $end) {
            $q->whereNull('start_time')
                ->orWhereNull('end_time');

            if ($start !== '' && $end !== '') {
                $q->orWhere(function ($qq) use ($start, $end) {
                    $qq->whereNotNull('start_time')
                        ->whereNotNull('end_time')
                        ->where('start_time', '<', $end)
                        ->where('end_time', '>', $start);
                });
            }
        });

        return $query->orderByDesc('blocks_scheduling')->orderBy('id')->first();
    }

    private function replacementOccupancyConflicts(array $payload, ?TimetableEntry $ignore = null): array
    {
        $tenantId = (int) ($payload['tenant_id'] ?? 0);
        $entryDate = (string) ($payload['entry_date'] ?? '');
        $start = (string) ($payload['start_time'] ?? '');
        $end = (string) ($payload['end_time'] ?? '');

        if ($tenantId <= 0 || $entryDate === '' || $start === '' || $end === '') {
            return [];
        }

        $query = TimetableReplacement::query()
            ->forTenant($tenantId)
            ->active()
            ->whereDate('replacement_date', $entryDate)
            ->with(['timetableEntry'])
            ->whereHas('timetableEntry', function ($q) {
                $q->where('status', '!=', 'cancelled');
            })
            ->where(function ($q) use ($start, $end) {
                $q->where(function ($qq) use ($start, $end) {
                    $qq->whereNotNull('start_time')
                        ->whereNotNull('end_time')
                        ->where('start_time', '<', $end)
                        ->where('end_time', '>', $start);
                })->orWhereHas('timetableEntry', function ($qq) use ($start, $end) {
                    $qq->where('start_time', '<', $end)
                        ->where('end_time', '>', $start);
                });
            });

        if (! empty($payload['replacement_id'])) {
            $query->whereKeyNot((int) $payload['replacement_id']);
        }
        if (! empty($payload['replacement_for_entry_id'])) {
            $query->where('timetable_entry_id', '!=', (int) $payload['replacement_for_entry_id']);
        } elseif ($ignore) {
            $query->where('timetable_entry_id', '!=', $ignore->id);
        }

        $conflicts = [];

        if (! empty($payload['classe_id'])) {
            $classConflict = (clone $query)->whereHas('timetableEntry', function ($q) use ($payload) {
                $q->where('classe_id', (int) $payload['classe_id']);
            })->first();
            if ($classConflict) {
                $conflicts['replacement_classe'] = $classConflict;
            }
        }

        $teacherId = (int) ($payload['replacement_enseignant_id'] ?? $payload['enseignant_id'] ?? 0);
        if ($teacherId > 0) {
            $teacherConflict = (clone $query)->where(function ($q) use ($teacherId) {
                $q->where('replacement_enseignant_id', $teacherId)
                    ->orWhere(function ($qq) use ($teacherId) {
                        $qq->whereNull('replacement_enseignant_id')
                            ->whereHas('timetableEntry', fn ($q3) => $q3->where('enseignant_id', $teacherId));
                    });
            })->first();
            if ($teacherConflict) {
                $conflicts['replacement_enseignant'] = $teacherConflict;
            }
        }

        $roomId = (int) ($payload['replacement_salle_id'] ?? $payload['salle_id'] ?? 0);
        if ($roomId > 0) {
            $roomConflict = (clone $query)->where(function ($q) use ($roomId) {
                $q->where('replacement_salle_id', $roomId)
                    ->orWhere(function ($qq) use ($roomId) {
                        $qq->whereNull('replacement_salle_id')
                            ->whereHas('timetableEntry', fn ($q3) => $q3->where('salle_id', $roomId));
                    });
            })->first();
            if ($roomConflict) {
                $conflicts['replacement_salle'] = $roomConflict;
            }
        }

        return $conflicts;
    }
}
