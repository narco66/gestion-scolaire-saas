<?php

namespace App\Http\Controllers;

use App\Http\Requests\Timetable\StoreTimetableExceptionRequest;
use App\Http\Requests\Timetable\UpdateTimetableExceptionRequest;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Salle;
use App\Models\Timetable;
use App\Models\TimetableException;
use App\Services\TimetableVersioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TimetableExceptionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', TimetableException::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $query = TimetableException::query()
            ->forTenant($tenantId)
            ->with(['timetable', 'classe', 'enseignant', 'salle'])
            ->orderByDesc('exception_date')
            ->orderByDesc('id');

        if ($request->filled('timetable_id')) {
            $query->where('timetable_id', (int) $request->input('timetable_id'));
        }

        $exceptions = $query->paginate(20)->withQueryString();
        $timetables = Timetable::query()->forTenant($tenantId)->orderByDesc('id')->get();

        return view('timetables.exceptions.index', compact('exceptions', 'timetables'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', TimetableException::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $timetables = Timetable::query()->forTenant($tenantId)->orderByDesc('id')->get();
        $classes = Classe::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $teachers = Enseignant::query()->where('tenant_id', $tenantId)->orderBy('nom')->orderBy('prenom')->get();
        $rooms = Salle::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();

        return view('timetables.exceptions.create', compact('timetables', 'classes', 'teachers', 'rooms'));
    }

    public function store(StoreTimetableExceptionRequest $request): RedirectResponse
    {
        $this->authorize('create', TimetableException::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $payload = $request->validated();

        $created = DB::transaction(function () use ($payload, $tenantId): TimetableException {
            return TimetableException::query()->create([
                'tenant_id' => $tenantId,
                'timetable_id' => $payload['timetable_id'] ?? null,
                'exception_date' => $payload['exception_date'],
                'label' => $payload['label'],
                'type' => $payload['type'],
                'scope' => $payload['scope'],
                'classe_id' => $payload['classe_id'] ?? null,
                'enseignant_id' => $payload['enseignant_id'] ?? null,
                'salle_id' => $payload['salle_id'] ?? null,
                'start_time' => $payload['start_time'] ?? null,
                'end_time' => $payload['end_time'] ?? null,
                'blocks_scheduling' => (bool) ($payload['blocks_scheduling'] ?? true),
                'status' => $payload['status'] ?? 'active',
                'notes' => $payload['notes'] ?? null,
            ]);
        });

        if ($created->timetable_id) {
            app(TimetableVersioningService::class)->snapshot(
                $created->timetable_id,
                'exception.created',
                'Creation exception calendaire',
                ['exception_id' => $created->id]
            );
        }

        return redirect()->route('timetable-exceptions.index', [
            'timetable_id' => $payload['timetable_id'] ?? null,
        ])->with('success', 'Exception calendaire enregistree.');
    }

    public function edit(TimetableException $timetableException)
    {
        $this->authorize('update', $timetableException);

        $tenantId = (int) Auth::user()->tenant_id;
        $timetables = Timetable::query()->forTenant($tenantId)->orderByDesc('id')->get();
        $classes = Classe::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $teachers = Enseignant::query()->where('tenant_id', $tenantId)->orderBy('nom')->orderBy('prenom')->get();
        $rooms = Salle::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();

        return view('timetables.exceptions.edit', compact('timetableException', 'timetables', 'classes', 'teachers', 'rooms'));
    }

    public function update(UpdateTimetableExceptionRequest $request, TimetableException $timetableException): RedirectResponse
    {
        $this->authorize('update', $timetableException);

        $payload = $request->validated();

        DB::transaction(function () use ($timetableException, $payload): void {
            $timetableException->update([
                'timetable_id' => $payload['timetable_id'] ?? null,
                'exception_date' => $payload['exception_date'],
                'label' => $payload['label'],
                'type' => $payload['type'],
                'scope' => $payload['scope'],
                'classe_id' => $payload['classe_id'] ?? null,
                'enseignant_id' => $payload['enseignant_id'] ?? null,
                'salle_id' => $payload['salle_id'] ?? null,
                'start_time' => $payload['start_time'] ?? null,
                'end_time' => $payload['end_time'] ?? null,
                'blocks_scheduling' => (bool) ($payload['blocks_scheduling'] ?? true),
                'status' => $payload['status'] ?? 'active',
                'notes' => $payload['notes'] ?? null,
            ]);
        });

        if ($timetableException->timetable_id) {
            app(TimetableVersioningService::class)->snapshot(
                $timetableException->timetable_id,
                'exception.updated',
                'Modification exception calendaire',
                ['exception_id' => $timetableException->id]
            );
        }

        return redirect()->route('timetable-exceptions.index', [
            'timetable_id' => $timetableException->timetable_id,
        ])->with('success', 'Exception calendaire modifiee.');
    }

    public function cancel(TimetableException $timetableException): RedirectResponse
    {
        $this->authorize('update', $timetableException);

        $timetableException->update(['status' => 'cancelled']);
        if ($timetableException->timetable_id) {
            app(TimetableVersioningService::class)->snapshot(
                $timetableException->timetable_id,
                'exception.cancelled',
                'Annulation exception calendaire',
                ['exception_id' => $timetableException->id]
            );
        }

        return redirect()->route('timetable-exceptions.index', [
            'timetable_id' => $timetableException->timetable_id,
        ])->with('success', 'Exception calendaire annulee.');
    }
}
