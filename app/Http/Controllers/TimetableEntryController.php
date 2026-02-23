<?php

namespace App\Http\Controllers;

use App\Http\Requests\Timetable\StoreTimetableEntryRequest;
use App\Http\Requests\Timetable\UpdateTimetableEntryRequest;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Services\TimetableVersioningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TimetableEntryController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function store(StoreTimetableEntryRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('createEntry', TimetableEntry::class);

        $payload = $request->validated();
        $tenantId = (int) Auth::user()->tenant_id;

        $entry = DB::transaction(function () use ($payload, $tenantId): TimetableEntry {
            /** @var Timetable $timetable */
            $timetable = Timetable::query()->lockForUpdate()->findOrFail((int) $payload['timetable_id']);

            if ($timetable->status === 'published') {
                abort(422, 'Cet emploi du temps est publie et verrouille pour modification.');
            }

            return TimetableEntry::query()->create([
                'tenant_id' => $tenantId,
                'timetable_id' => $timetable->id,
                'day_of_week' => (int) $payload['day_of_week'],
                'start_time' => $payload['start_time'],
                'end_time' => $payload['end_time'],
                'time_slot_id' => $payload['time_slot_id'] ?? null,
                'classe_id' => (int) $payload['classe_id'],
                'enseignant_id' => (int) $payload['enseignant_id'],
                'salle_id' => (int) $payload['salle_id'],
                'matiere_id' => $payload['matiere_id'] ?? null,
                'subject_label' => $payload['subject_label'] ?? null,
                'group_label' => $payload['group_label'] ?? null,
                'recurrence_rule' => $payload['recurrence_rule'] ?? 'weekly',
                'status' => $payload['status'] ?? 'draft',
                'notes' => $payload['notes'] ?? null,
                'created_by_user_id' => Auth::id(),
                'updated_by_user_id' => Auth::id(),
            ]);
        });

        Cache::increment('timetable:grid:version:'.$entry->timetable_id);
        app(TimetableVersioningService::class)->snapshot(
            $entry->timetable_id,
            'entry.created',
            'Ajout seance',
            ['entry_id' => $entry->id]
        );

        if ($request->wantsJson()) {
            return response()->json($entry->load(['classe', 'enseignant', 'salle', 'matiere', 'timeSlot']), 201);
        }

        return redirect()->route('timetables.show', $entry->timetable_id)->with('success', 'Seance ajoutee.');
    }

    public function update(UpdateTimetableEntryRequest $request, TimetableEntry $timetableEntry): RedirectResponse|JsonResponse
    {
        $this->authorize('updateEntry', $timetableEntry);

        $payload = $request->validated();

        DB::transaction(function () use ($timetableEntry, $payload): void {
            $entry = TimetableEntry::query()->with('timetable')->lockForUpdate()->findOrFail($timetableEntry->id);
            if ($entry->timetable && $entry->timetable->status === 'published') {
                abort(422, 'Cet emploi du temps est publie et verrouille pour modification.');
            }

            $entry->update(array_merge($payload, [
                'updated_by_user_id' => Auth::id(),
            ]));
        });

        $timetableEntry->refresh();

        Cache::increment('timetable:grid:version:'.$timetableEntry->timetable_id);
        app(TimetableVersioningService::class)->snapshot(
            $timetableEntry->timetable_id,
            'entry.updated',
            'Modification seance',
            ['entry_id' => $timetableEntry->id]
        );

        if ($request->wantsJson()) {
            return response()->json($timetableEntry->load(['classe', 'enseignant', 'salle', 'matiere', 'timeSlot']));
        }

        return redirect()->route('timetables.show', $timetableEntry->timetable_id)->with('success', 'Seance modifiee.');
    }

    public function destroy(TimetableEntry $timetableEntry): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $timetableEntry);

        $timetableId = $timetableEntry->timetable_id;
        DB::transaction(function () use ($timetableEntry): void {
            $entry = TimetableEntry::query()->with('timetable')->lockForUpdate()->findOrFail($timetableEntry->id);
            if ($entry->timetable && $entry->timetable->status === 'published') {
                abort(422, 'Cet emploi du temps est publie et verrouille pour suppression.');
            }
            $entry->delete();
        });

        Cache::increment('timetable:grid:version:'.$timetableId);
        app(TimetableVersioningService::class)->snapshot(
            $timetableId,
            'entry.deleted',
            'Suppression seance',
            ['entry_id' => $timetableEntry->id]
        );

        if (request()->wantsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->route('timetables.show', $timetableId)->with('success', 'Seance supprimee.');
    }
}
