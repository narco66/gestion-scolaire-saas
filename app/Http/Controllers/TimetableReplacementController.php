<?php

namespace App\Http\Controllers;

use App\Http\Requests\Timetable\StoreTimetableReplacementRequest;
use App\Http\Requests\Timetable\UpdateTimetableReplacementRequest;
use App\Models\Enseignant;
use App\Models\Matiere;
use App\Models\Salle;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Models\TimetableReplacement;
use App\Services\TimetableVersioningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TimetableReplacementController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', TimetableReplacement::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $query = TimetableReplacement::query()
            ->forTenant($tenantId)
            ->with(['timetable', 'timetableEntry.classe', 'replacementTeacher', 'replacementRoom', 'replacementSubject'])
            ->orderByDesc('replacement_date')
            ->orderByDesc('id');

        if ($request->filled('timetable_id')) {
            $query->where('timetable_id', (int) $request->input('timetable_id'));
        }

        $replacements = $query->paginate(20)->withQueryString();
        $timetables = Timetable::query()->forTenant($tenantId)->orderByDesc('id')->get();

        return view('timetables.replacements.index', compact('replacements', 'timetables'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', TimetableReplacement::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $timetables = Timetable::query()->forTenant($tenantId)->orderByDesc('id')->get();

        $entries = TimetableEntry::query()
            ->where('tenant_id', $tenantId)
            ->with(['timetable', 'classe', 'enseignant', 'salle', 'matiere'])
            ->when($request->filled('timetable_id'), fn ($q) => $q->where('timetable_id', (int) $request->input('timetable_id')))
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        $teachers = Enseignant::query()->where('tenant_id', $tenantId)->orderBy('nom')->orderBy('prenom')->get();
        $rooms = Salle::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $subjects = Matiere::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();

        return view('timetables.replacements.create', compact('timetables', 'entries', 'teachers', 'rooms', 'subjects'));
    }

    public function store(StoreTimetableReplacementRequest $request): RedirectResponse
    {
        $this->authorize('create', TimetableReplacement::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $payload = $request->validated();

        /** @var TimetableEntry $entry */
        $entry = TimetableEntry::query()->where('tenant_id', $tenantId)->findOrFail((int) $payload['timetable_entry_id']);

        $created = DB::transaction(function () use ($payload, $tenantId, $entry): TimetableReplacement {
            return TimetableReplacement::query()->create([
                'tenant_id' => $tenantId,
                'timetable_id' => $entry->timetable_id,
                'timetable_entry_id' => $entry->id,
                'replacement_date' => $payload['replacement_date'],
                'replacement_enseignant_id' => $payload['replacement_enseignant_id'] ?? null,
                'replacement_salle_id' => $payload['replacement_salle_id'] ?? null,
                'replacement_matiere_id' => $payload['replacement_matiere_id'] ?? null,
                'start_time' => $payload['start_time'] ?? null,
                'end_time' => $payload['end_time'] ?? null,
                'status' => $payload['status'] ?? 'planned',
                'reason' => $payload['reason'] ?? null,
                'notes' => $payload['notes'] ?? null,
                'created_by_user_id' => Auth::id(),
            ]);
        });

        app(TimetableVersioningService::class)->snapshot(
            $entry->timetable_id,
            'replacement.created',
            'Creation remplacement',
            ['replacement_id' => $created->id]
        );

        return redirect()->route('timetable-replacements.index', ['timetable_id' => $entry->timetable_id])
            ->with('success', 'Remplacement enregistre.');
    }

    public function edit(Request $request, TimetableReplacement $timetableReplacement)
    {
        $this->authorize('update', $timetableReplacement);

        $tenantId = (int) Auth::user()->tenant_id;
        $timetables = Timetable::query()->forTenant($tenantId)->orderByDesc('id')->get();

        $entries = TimetableEntry::query()
            ->where('tenant_id', $tenantId)
            ->with(['timetable', 'classe', 'enseignant', 'salle', 'matiere'])
            ->when($request->filled('timetable_id'), fn ($q) => $q->where('timetable_id', (int) $request->input('timetable_id')))
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        $teachers = Enseignant::query()->where('tenant_id', $tenantId)->orderBy('nom')->orderBy('prenom')->get();
        $rooms = Salle::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $subjects = Matiere::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();

        return view('timetables.replacements.edit', compact('timetableReplacement', 'timetables', 'entries', 'teachers', 'rooms', 'subjects'));
    }

    public function update(UpdateTimetableReplacementRequest $request, TimetableReplacement $timetableReplacement): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $timetableReplacement);

        $tenantId = (int) Auth::user()->tenant_id;
        $payload = $request->validated();

        /** @var TimetableEntry $entry */
        $entry = TimetableEntry::query()->where('tenant_id', $tenantId)->findOrFail((int) $payload['timetable_entry_id']);

        DB::transaction(function () use ($payload, $entry, $timetableReplacement): void {
            $timetableReplacement->update([
                'timetable_id' => $entry->timetable_id,
                'timetable_entry_id' => $entry->id,
                'replacement_date' => $payload['replacement_date'],
                'replacement_enseignant_id' => $payload['replacement_enseignant_id'] ?? null,
                'replacement_salle_id' => $payload['replacement_salle_id'] ?? null,
                'replacement_matiere_id' => $payload['replacement_matiere_id'] ?? null,
                'start_time' => $payload['start_time'] ?? null,
                'end_time' => $payload['end_time'] ?? null,
                'status' => $payload['status'] ?? 'planned',
                'reason' => $payload['reason'] ?? null,
                'notes' => $payload['notes'] ?? null,
            ]);
        });

        app(TimetableVersioningService::class)->snapshot(
            $entry->timetable_id,
            'replacement.updated',
            'Modification remplacement',
            ['replacement_id' => $timetableReplacement->id]
        );

        if ($request->wantsJson()) {
            return response()->json(
                $timetableReplacement->fresh()->load(['timetableEntry', 'replacementTeacher', 'replacementRoom', 'replacementSubject'])
            );
        }

        return redirect()->route('timetable-replacements.index', ['timetable_id' => $entry->timetable_id])
            ->with('success', 'Remplacement modifie.');
    }

    public function cancel(TimetableReplacement $timetableReplacement): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $timetableReplacement);

        $timetableReplacement->update(['status' => 'cancelled']);
        if ($timetableReplacement->timetable_id) {
            app(TimetableVersioningService::class)->snapshot(
                $timetableReplacement->timetable_id,
                'replacement.cancelled',
                'Annulation remplacement',
                ['replacement_id' => $timetableReplacement->id]
            );
        }

        if (request()->wantsJson()) {
            return response()->json([
                'message' => 'Remplacement annule.',
                'replacement_id' => $timetableReplacement->id,
                'status' => 'cancelled',
            ]);
        }

        return redirect()->route('timetable-replacements.index', ['timetable_id' => $timetableReplacement->timetable_id])
            ->with('success', 'Remplacement annule.');
    }
}
