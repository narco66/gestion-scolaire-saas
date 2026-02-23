<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmploiDuTemps\StoreEmploiDuTempsRequest;
use App\Http\Requests\EmploiDuTemps\UpdateEmploiDuTempsRequest;
use App\Models\EmploiDuTemps;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Matiere;
use App\Models\Salle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmploiDuTempsController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index(Request $request)
    {
        $this->authorize('viewAny', EmploiDuTemps::class);

        $emplois = EmploiDuTemps::where('tenant_id', Auth::user()->tenant_id)
            ->with(['classe', 'enseignant', 'salle'])
            ->orderBy('jour')
            ->orderBy('heure_debut')
            ->paginate(30);

        if ($request->wantsJson()) return response()->json($emplois);
        return view('emplois_du_temps.index', compact('emplois'));
    }

    public function create()
    {
        $this->authorize('create', EmploiDuTemps::class);

        $classes = Classe::where('tenant_id', Auth::user()->tenant_id)->get();
        $enseignants = Enseignant::where('tenant_id', Auth::user()->tenant_id)->get();
        $matieres = Matiere::where('tenant_id', Auth::user()->tenant_id)->orderBy('nom')->get();
        $salles = Salle::where('tenant_id', Auth::user()->tenant_id)->get();
        return view('emplois_du_temps.create', compact('classes', 'enseignants', 'matieres', 'salles'));
    }

    public function store(StoreEmploiDuTempsRequest $request)
    {
        $this->authorize('create', EmploiDuTemps::class);
        $validated = $request->validated();
        $validated['tenant_id'] = Auth::user()->tenant_id;
        $emploi = EmploiDuTemps::create($validated);

        if ($request->wantsJson()) return response()->json($emploi, 201);
        return redirect()->route('emplois-du-temps.index')->with('success', 'Créneau ajouté.');
    }

    public function show(EmploiDuTemps $emploi)
    {
        $this->authorize('view', $emploi);
        $emploi->load(['classe', 'enseignant', 'salle']);
        return view('emplois_du_temps.show', compact('emploi'));
    }

    public function edit(EmploiDuTemps $emploi)
    {
        $this->authorize('update', $emploi);
        $classes = Classe::where('tenant_id', Auth::user()->tenant_id)->get();
        $enseignants = Enseignant::where('tenant_id', Auth::user()->tenant_id)->get();
        $matieres = Matiere::where('tenant_id', Auth::user()->tenant_id)->orderBy('nom')->get();
        $salles = Salle::where('tenant_id', Auth::user()->tenant_id)->get();
        return view('emplois_du_temps.edit', compact('emploi', 'classes', 'enseignants', 'matieres', 'salles'));
    }

    public function update(UpdateEmploiDuTempsRequest $request, EmploiDuTemps $emploi)
    {
        $this->authorize('update', $emploi);
        $validated = $request->validated();
        $emploi->update($validated);

        if ($request->wantsJson()) return response()->json($emploi);
        return redirect()->route('emplois-du-temps.index')->with('success', 'Créneau modifié.');
    }

    public function destroy(EmploiDuTemps $emploi)
    {
        $this->authorize('delete', $emploi);
        $emploi->delete();

        if (request()->wantsJson()) return response()->json(null, 204);
        return redirect()->route('emplois-du-temps.index')->with('success', 'Créneau supprimé.');
    }
}
