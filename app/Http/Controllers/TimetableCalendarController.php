<?php

namespace App\Http\Controllers;

use App\Http\Requests\Timetable\TimetableCalendarFilterRequest;
use App\Http\Requests\Timetable\TimetableFreeSlotSuggestionRequest;
use App\Models\TimetableEntry;
use App\Services\Timetable\TimetableEventMapper;
use App\Services\Timetable\TimetableQueryService;
use App\Services\TimetableConflictService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class TimetableCalendarController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(TimetableCalendarFilterRequest $request, TimetableQueryService $queryService)
    {
        $this->authorize('viewAny', TimetableEntry::class);

        $user = Auth::user();
        $filters = $queryService->normalizeFilters($user, $request->validated());

        return view('timetables.calendar', [
            'filterOptions' => $queryService->calendarFilterOptions($user, $filters),
            'initialFilters' => $filters,
            'eventsEndpoint' => route('api.timetables.events'),
            'canEditCalendarEntries' => Gate::allows('updateEntry', new TimetableEntry(['tenant_id' => (int) $user->tenant_id])),
        ]);
    }

    public function events(
        TimetableCalendarFilterRequest $request,
        TimetableQueryService $queryService,
        TimetableEventMapper $eventMapper
    ): JsonResponse {
        $this->authorize('viewAny', TimetableEntry::class);

        $user = Auth::user();
        $filters = $queryService->normalizeFilters($user, $request->validated());
        $dataset = $queryService->calendarDataset($user, $filters);
        $events = $eventMapper->map($dataset, $filters);

        return response()->json([
            'events' => $events,
            'meta' => [
                'scope' => $filters['view'],
                'range_start' => $dataset['range']['start']->toDateString(),
                'range_end_exclusive' => $dataset['range']['end']->toDateString(),
                'source' => $dataset['source'],
                'timezone' => config('app.timezone'),
                'timetable' => $dataset['timetable'] ? [
                    'id' => $dataset['timetable']->id,
                    'name' => $dataset['timetable']->name,
                    'status' => $dataset['timetable']->status,
                ] : null,
            ],
        ]);
    }

    public function exportPdf(
        TimetableCalendarFilterRequest $request,
        TimetableQueryService $queryService,
        TimetableEventMapper $eventMapper
    ) {
        $this->authorize('viewAny', TimetableEntry::class);

        $user = Auth::user();
        $filters = $queryService->normalizeFilters($user, $request->validated());
        $dataset = $queryService->calendarDataset($user, $filters);
        $events = collect($eventMapper->map($dataset, $filters))
            ->filter(fn (array $e) => (($e['extendedProps']['kind'] ?? null) === 'session'))
            ->sortBy(['start', 'title'])
            ->values();

        $eventsByDay = $events->groupBy(function (array $event) {
            return Carbon::parse((string) $event['start'])->toDateString();
        })->sortKeys();

        $pdf = Pdf::loadView('timetables.exports.calendar_week_pdf', [
            'filters' => $filters,
            'dataset' => $dataset,
            'events' => $events,
            'eventsByDay' => $eventsByDay,
            'rangeStart' => $dataset['range']['start'],
            'rangeEndExclusive' => $dataset['range']['end'],
        ]);

        $fileDate = $dataset['range']['start']->format('Y-m-d');
        return $pdf->download("edt-calendrier-{$fileDate}.pdf");
    }

    public function freeSlotSuggestions(
        TimetableFreeSlotSuggestionRequest $request,
        TimetableConflictService $conflictService
    ): JsonResponse {
        $this->authorize('viewAny', TimetableEntry::class);

        $payload = $request->validated();
        $payload['tenant_id'] = (int) Auth::user()->tenant_id;

        $entry = null;
        if (! empty($payload['entry_id'])) {
            $entry = TimetableEntry::query()->find((int) $payload['entry_id']);
            if ($entry) {
                $this->authorize('updateEntry', $entry);
            }
        }

        $conflicts = $conflictService->detectConflicts($payload, $entry);
        $messages = $conflictService->conflictMessages($conflicts);

        $suggestions = $conflictService->suggestFreeTimeSlots($payload, $entry)
            ->take(5)
            ->map(fn ($slot) => [
                'id' => $slot->id,
                'label' => $slot->label,
                'start_time' => substr((string) $slot->start_time, 0, 5),
                'end_time' => substr((string) $slot->end_time, 0, 5),
            ])
            ->values();

        return response()->json([
            'conflicts' => array_keys($conflicts),
            'messages' => array_values($messages),
            'suggestions' => $suggestions,
        ]);
    }
}
