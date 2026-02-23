<?php

namespace App\Http\Controllers;

use App\Http\Requests\Salle\StoreSalleRequest;
use App\Http\Requests\Salle\UpdateSalleRequest;
use App\Models\Salle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SalleController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Salle::class);

        $salles = Salle::where('tenant_id', Auth::user()->tenant_id)
            ->orderBy('nom')
            ->paginate(30);

        if ($request->wantsJson()) return response()->json($salles);
        return view('salles.index', compact('salles'));
    }

    public function create()
    {
        $this->authorize('create', Salle::class);

        return view('salles.create');
    }

    public function store(StoreSalleRequest $request)
    {
        $this->authorize('create', Salle::class);

        $validated = $request->validated();
        $validated['tenant_id'] = Auth::user()->tenant_id;
        $salle = Salle::create($validated);

        if ($request->wantsJson()) return response()->json($salle, 201);
        return redirect()->route('salles.index')->with('success', 'Salle créée.');
    }

    public function show(Salle $salle)
    {
        $this->authorize('view', $salle);
        return view('salles.show', compact('salle'));
    }

    public function edit(Salle $salle)
    {
        $this->authorize('update', $salle);
        return view('salles.edit', compact('salle'));
    }

    public function update(UpdateSalleRequest $request, Salle $salle)
    {
        $this->authorize('update', $salle);
        $validated = $request->validated();
        $salle->update($validated);

        if ($request->wantsJson()) return response()->json($salle);
        return redirect()->route('salles.index')->with('success', 'Salle modifiée.');
    }

    public function destroy(Salle $salle)
    {
        $this->authorize('delete', $salle);
        $salle->delete();

        if (request()->wantsJson()) return response()->json(null, 204);
        return redirect()->route('salles.index')->with('success', 'Salle supprimée.');
    }
}
