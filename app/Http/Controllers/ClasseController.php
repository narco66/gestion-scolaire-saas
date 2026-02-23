<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Enseignant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClasseController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Classe::class);

        $tenantId = Auth::user()->tenant_id;

        $query = Classe::where('tenant_id', $tenantId)
            ->with('professeurPrincipal')
            ->withCount('eleves');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nom', 'like', '%'.$request->search.'%')
                  ->orWhere('niveau', 'like', '%'.$request->search.'%');
            });
        }

        $classes = $query->orderBy('nom')->paginate(20);

        // KPIs
        $base = Classe::where('tenant_id', $tenantId)->withCount('eleves');
        $allClasses      = (clone $base)->get();
        $totalClasses    = $allClasses->count();
        $effectifTotal   = $allClasses->sum('eleves_count');
        $effectifMoyen   = $totalClasses > 0 ? round($effectifTotal / $totalClasses) : 0;
        $plusGrandeClasse = $allClasses->sortByDesc('eleves_count')->first();

        if ($request->wantsJson()) return response()->json($classes);
        return view('classes.index', compact('classes', 'totalClasses', 'effectifTotal', 'effectifMoyen', 'plusGrandeClasse'));
    }

    public function create()
    {
        $this->authorize('create', Classe::class);

        $enseignants = Enseignant::where('tenant_id', Auth::user()->tenant_id)->get();
        return view('classes.create', compact('enseignants'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Classe::class);

        $validated = $request->validate([
            'nom' => 'required|string|max:30',
            'niveau' => 'required|string|max:20',
            'effectif' => 'nullable|integer|min:0',
            'professeur_principal_id' => 'nullable|exists:enseignants,id',
            'annee_scolaire' => 'required|string|max:9',
        ]);
        $validated['tenant_id'] = Auth::user()->tenant_id;
        $classe = Classe::create($validated);

        if ($request->wantsJson()) return response()->json($classe, 201);
        return redirect()->route('classes.index')->with('success', 'Classe créée.');
    }

    public function show(Classe $classe)
    {
        $this->authorize('view', $classe);
        $classe->load('professeurPrincipal', 'eleves', 'enseignants');
        return view('classes.show', compact('classe'));
    }

    public function edit(Classe $classe)
    {
        $this->authorize('update', $classe);
        $enseignants = Enseignant::where('tenant_id', Auth::user()->tenant_id)->get();
        return view('classes.edit', compact('classe', 'enseignants'));
    }

    public function update(Request $request, Classe $classe)
    {
        $this->authorize('update', $classe);
        $validated = $request->validate([
            'nom' => 'required|string|max:30',
            'niveau' => 'required|string|max:20',
            'effectif' => 'nullable|integer|min:0',
            'professeur_principal_id' => 'nullable|exists:enseignants,id',
            'annee_scolaire' => 'required|string|max:9',
        ]);
        $classe->update($validated);

        if ($request->wantsJson()) return response()->json($classe);
        return redirect()->route('classes.index')->with('success', 'Classe modifiée.');
    }

    public function destroy(Classe $classe)
    {
        $this->authorize('delete', $classe);
        $classe->delete();

        if (request()->wantsJson()) return response()->json(null, 204);
        return redirect()->route('classes.index')->with('success', 'Classe supprimée.');
    }
}
