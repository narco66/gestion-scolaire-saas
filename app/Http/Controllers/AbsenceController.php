<?php

namespace App\Http\Controllers;

use App\Http\Requests\Absence\StoreAbsenceRequest;
use App\Http\Requests\Absence\UpdateAbsenceRequest;
use App\Models\Absence;
use App\Models\Eleve;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AbsenceController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Absence::class);

        $tenantId = Auth::user()->tenant_id;
        $now = now();

        $query = Absence::where('tenant_id', $tenantId)->with('eleve');

        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $q->where('motif', 'like', '%'.$request->q.'%')
                  ->orWhereHas('eleve', fn($e) => $e->where('nom', 'like', '%'.$request->q.'%')
                      ->orWhere('prenom', 'like', '%'.$request->q.'%'));
            });
        }
        if ($request->filled('justifie')) {
            $query->where('justifie', (bool)$request->justifie);
        }

        $absences = $query->orderByDesc('date')->paginate(20);

        // KPIs
        $base = Absence::where('tenant_id', $tenantId);
        $totalAbsences  = (clone $base)->count();
        $totalMois      = (clone $base)->whereYear('date', $now->year)->whereMonth('date', $now->month)->count();
        $justifiees     = (clone $base)->where('justifie', true)->count();
        $nonJustifiees  = (clone $base)->where('justifie', false)->count();

        if ($request->wantsJson()) return response()->json($absences);
        return view('absences.index', compact('absences', 'totalAbsences', 'totalMois', 'justifiees', 'nonJustifiees'));
    }

    public function create()
    {
        $this->authorize('create', Absence::class);

        $eleves = Eleve::where('tenant_id', Auth::user()->tenant_id)->get();
        return view('absences.create', compact('eleves'));
    }

    public function store(StoreAbsenceRequest $request)
    {
        $this->authorize('create', Absence::class);

        $validated = $request->validated();
        $validated['tenant_id'] = Auth::user()->tenant_id;
        $absence = Absence::create($validated);

        if ($request->wantsJson()) return response()->json($absence, 201);
        return redirect()->route('absences.index')->with('success', 'Absence enregistrée.');
    }

    public function show(Absence $absence)
    {
        $this->authorize('view', $absence);
        $absence->load('eleve');
        return view('absences.show', compact('absence'));
    }

    public function edit(Absence $absence)
    {
        $this->authorize('update', $absence);
        $eleves = Eleve::where('tenant_id', Auth::user()->tenant_id)->get();
        return view('absences.edit', compact('absence', 'eleves'));
    }

    public function update(UpdateAbsenceRequest $request, Absence $absence)
    {
        $this->authorize('update', $absence);
        $validated = $request->validated();
        $absence->update($validated);

        if ($request->wantsJson()) return response()->json($absence);
        return redirect()->route('absences.index')->with('success', 'Absence modifiée.');
    }

    public function destroy(Absence $absence)
    {
        $this->authorize('delete', $absence);
        $absence->delete();

        if (request()->wantsJson()) return response()->json(null, 204);
        return redirect()->route('absences.index')->with('success', 'Absence supprimée.');
    }
}
