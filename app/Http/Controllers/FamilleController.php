<?php

namespace App\Http\Controllers;

use App\Models\Famille;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FamilleController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Famille::class);

        $tenantId = Auth::user()->tenant_id;

        $query = Famille::where('tenant_id', $tenantId)->with('eleves');

        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $q->where('responsable_1', 'like', '%'.$request->q.'%')
                  ->orWhere('email', 'like', '%'.$request->q.'%')
                  ->orWhere('telephone', 'like', '%'.$request->q.'%');
            });
        }

        $familles = $query->orderBy('responsable_1')->paginate(20);

        // KPIs
        $base = Famille::where('tenant_id', $tenantId)->withCount('eleves');
        $allFamilles     = (clone $base)->get();
        $totalFamilles   = $allFamilles->count();
        $avecEnfants     = $allFamilles->where('eleves_count', '>', 0)->count();
        $sansEnfants     = $totalFamilles - $avecEnfants;
        $totalEnfants    = $allFamilles->sum('eleves_count');

        if ($request->wantsJson()) return response()->json($familles);
        return view('familles.index', compact('familles', 'totalFamilles', 'avecEnfants', 'sansEnfants', 'totalEnfants'));
    }

    public function create()
    {
        $this->authorize('create', Famille::class);

        return view('familles.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Famille::class);

        $validated = $request->validate([
            'responsable_1' => 'required|string|max:100',
            'responsable_2' => 'nullable|string|max:100',
            'adresse' => 'nullable|string',
            'telephone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:100',
        ]);
        $validated['tenant_id'] = Auth::user()->tenant_id;
        $famille = Famille::create($validated);

        if ($request->wantsJson()) return response()->json($famille, 201);
        return redirect()->route('familles.index')->with('success', 'Famille créée.');
    }

    public function show(Famille $famille)
    {
        $this->authorize('view', $famille);
        $famille->load('eleves');
        return view('familles.show', compact('famille'));
    }

    public function edit(Famille $famille)
    {
        $this->authorize('update', $famille);
        return view('familles.edit', compact('famille'));
    }

    public function update(Request $request, Famille $famille)
    {
        $this->authorize('update', $famille);
        $validated = $request->validate([
            'responsable_1' => 'required|string|max:100',
            'responsable_2' => 'nullable|string|max:100',
            'adresse' => 'nullable|string',
            'telephone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:100',
        ]);
        $famille->update($validated);

        if ($request->wantsJson()) return response()->json($famille);
        return redirect()->route('familles.index')->with('success', 'Famille modifiée.');
    }

    public function destroy(Famille $famille)
    {
        $this->authorize('delete', $famille);
        $famille->delete();

        if (request()->wantsJson()) return response()->json(null, 204);
        return redirect()->route('familles.index')->with('success', 'Famille supprimée.');
    }
}
