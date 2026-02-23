<?php

namespace App\Services;

use App\Models\Timetable;
use App\Models\TimetableVersion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TimetableVersioningService
{
    public function snapshot(Timetable|int $timetable, string $eventType, ?string $label = null, array $meta = []): TimetableVersion
    {
        $timetableModel = $timetable instanceof Timetable
            ? $timetable
            : Timetable::query()->findOrFail($timetable);

        return DB::transaction(function () use ($timetableModel, $eventType, $label, $meta): TimetableVersion {
            $timetable = Timetable::query()
                ->with([
                    'schoolYear',
                    'academicPeriod',
                    'entries' => fn ($q) => $q->with(['classe', 'enseignant', 'salle', 'matiere', 'timeSlot'])->orderBy('day_of_week')->orderBy('start_time'),
                    'exceptions' => fn ($q) => $q->with(['classe', 'enseignant', 'salle'])->orderBy('exception_date')->orderBy('id'),
                    'replacements' => fn ($q) => $q->with([
                        'timetableEntry',
                        'replacementTeacher',
                        'replacementRoom',
                        'replacementSubject',
                    ])->orderBy('replacement_date')->orderBy('id'),
                ])
                ->lockForUpdate()
                ->findOrFail($timetableModel->id);

            $currentVersion = (int) TimetableVersion::query()
                ->where('timetable_id', $timetable->id)
                ->lockForUpdate()
                ->max('version_no');

            $snapshot = [
                'timetable' => [
                    'id' => $timetable->id,
                    'tenant_id' => $timetable->tenant_id,
                    'name' => $timetable->name,
                    'school_year_id' => $timetable->school_year_id,
                    'academic_period_id' => $timetable->academic_period_id,
                    'week_pattern' => $timetable->week_pattern,
                    'status' => $timetable->status,
                    'use_time_slots' => (bool) $timetable->use_time_slots,
                    'published_at' => optional($timetable->published_at)->toDateTimeString(),
                    'entry_count' => $timetable->entries->count(),
                    'exception_count' => $timetable->exceptions->count(),
                    'replacement_count' => $timetable->replacements->count(),
                ],
                'entries' => $timetable->entries->map(fn ($e) => [
                    'id' => $e->id,
                    'day_of_week' => $e->day_of_week,
                    'start_time' => (string) $e->start_time,
                    'end_time' => (string) $e->end_time,
                    'time_slot_id' => $e->time_slot_id,
                    'classe_id' => $e->classe_id,
                    'classe' => $e->classe?->nom,
                    'enseignant_id' => $e->enseignant_id,
                    'enseignant' => trim(($e->enseignant?->nom ?? '').' '.($e->enseignant?->prenom ?? '')),
                    'salle_id' => $e->salle_id,
                    'salle' => $e->salle?->nom,
                    'matiere_id' => $e->matiere_id,
                    'matiere' => $e->matiere?->nom ?? $e->subject_label,
                    'recurrence_rule' => $e->recurrence_rule,
                    'status' => $e->status,
                ])->values()->all(),
                'exceptions' => $timetable->exceptions->map(fn ($x) => [
                    'id' => $x->id,
                    'date' => optional($x->exception_date)->toDateString(),
                    'label' => $x->label,
                    'type' => $x->type,
                    'scope' => $x->scope,
                    'classe_id' => $x->classe_id,
                    'enseignant_id' => $x->enseignant_id,
                    'salle_id' => $x->salle_id,
                    'start_time' => $x->start_time,
                    'end_time' => $x->end_time,
                    'blocks_scheduling' => (bool) $x->blocks_scheduling,
                    'status' => $x->status,
                ])->values()->all(),
                'replacements' => $timetable->replacements->map(fn ($r) => [
                    'id' => $r->id,
                    'timetable_entry_id' => $r->timetable_entry_id,
                    'replacement_date' => optional($r->replacement_date)->toDateString(),
                    'replacement_enseignant_id' => $r->replacement_enseignant_id,
                    'replacement_salle_id' => $r->replacement_salle_id,
                    'replacement_matiere_id' => $r->replacement_matiere_id,
                    'start_time' => $r->start_time,
                    'end_time' => $r->end_time,
                    'status' => $r->status,
                    'reason' => $r->reason,
                ])->values()->all(),
            ];

            return TimetableVersion::query()->create([
                'tenant_id' => $timetable->tenant_id,
                'timetable_id' => $timetable->id,
                'version_no' => $currentVersion + 1,
                'event_type' => $eventType,
                'label' => $label,
                'snapshot' => $snapshot,
                'meta' => $meta === [] ? null : $meta,
                'created_by_user_id' => Auth::id(),
            ]);
        });
    }
}

