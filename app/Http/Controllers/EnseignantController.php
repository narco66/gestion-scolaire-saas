<?php

namespace App\Http\Controllers;

use App\Http\Requests\Enseignant\StoreEnseignantRequest;
use App\Http\Requests\Enseignant\UpdateEnseignantRequest;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Matiere;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnseignantController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Enseignant::class);

        $tenantId = (int) Auth::user()->tenant_id;

        $query = Enseignant::query()
            ->where('tenant_id', $tenantId)
            ->with(['utilisateur', 'matieres', 'classes']);

        if ($request->filled('search')) {
            $s = (string) $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('nom', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('telephone', 'like', "%{$s}%");
            });
        }

        $enseignants = $query->orderBy('nom')->paginate(20);

        $base = Enseignant::query()->where('tenant_id', $tenantId);
        $totalEnseignants = (clone $base)->count();
        $avecMatiere = (clone $base)
            ->where(function ($q) {
                $q->whereHas('matieres')
                  ->orWhereNotNull('matiere');
            })
            ->count();
        $avecClasse = (clone $base)->whereHas('classes')->count();

        if ($request->wantsJson()) {
            return response()->json($enseignants);
        }

        return view('enseignants.index', compact('enseignants', 'totalEnseignants', 'avecMatiere', 'avecClasse'));
    }

    public function create()
    {
        $this->authorize('create', Enseignant::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $matieres = Matiere::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $classes = Classe::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $utilisateurs = Utilisateur::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();

        return view('enseignants.create', compact('matieres', 'classes', 'utilisateurs'));
    }

    public function store(StoreEnseignantRequest $request)
    {
        $this->authorize('create', Enseignant::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $validated = $request->validated();
        $validated['tenant_id'] = $tenantId;

        $enseignant = Enseignant::create($validated);

        $this->syncEnseignantRelations($enseignant, $request, $tenantId);

        if ($request->wantsJson()) {
            return response()->json($enseignant->load(['matieres', 'classes']), 201);
        }

        return redirect()->route('enseignants.index')->with('success', 'Enseignant cree.');
    }

    public function show(Enseignant $enseignant)
    {
        $this->authorize('view', $enseignant);
        $enseignant->load(['utilisateur', 'matieres', 'classes']);

        return view('enseignants.show', compact('enseignant'));
    }

    public function edit(Enseignant $enseignant)
    {
        $this->authorize('update', $enseignant);

        $enseignant->load(['matieres', 'classes']);
        $tenantId = (int) ($enseignant->tenant_id ?: Auth::user()->tenant_id);

        // Robustesse: afficher les matieres du tenant + celles deja liees a l'enseignant
        // (utile si les donnees historiques n'ont pas le meme tenant_id ou si la relation est legacy).
        $matieres = Matiere::query()
            ->where(function ($q) use ($tenantId, $enseignant) {
                $q->where('tenant_id', $tenantId);
                if ($enseignant->matieres->isNotEmpty()) {
                    $q->orWhereIn('id', $enseignant->matieres->pluck('id'));
                }
            })
            ->orderBy('nom')
            ->get()
            ->unique('id')
            ->values();

        $classes = Classe::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $utilisateurs = Utilisateur::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();

        return view('enseignants.edit', compact('enseignant', 'matieres', 'classes', 'utilisateurs'));
    }

    public function update(UpdateEnseignantRequest $request, Enseignant $enseignant)
    {
        $this->authorize('update', $enseignant);

        $validated = $request->validated();
        $enseignant->update($validated);

        $tenantId = (int) ($enseignant->tenant_id ?: Auth::user()->tenant_id);
        $this->syncEnseignantRelations($enseignant, $request, $tenantId);

        if ($request->wantsJson()) {
            return response()->json($enseignant->load(['matieres', 'classes']));
        }

        return redirect()->route('enseignants.index')->with('success', 'Enseignant modifie.');
    }

    public function destroy(Enseignant $enseignant)
    {
        $this->authorize('delete', $enseignant);

        $enseignant->matieres()->detach();
        $enseignant->classes()->detach();
        $enseignant->delete();

        if (request()->wantsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->route('enseignants.index')->with('success', 'Enseignant supprime.');
    }

    private function syncEnseignantRelations(Enseignant $enseignant, Request $request, int $tenantId): void
    {
        $matiereIds = Matiere::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('id', array_unique(array_map('intval', (array) $request->input('matieres', []))))
            ->pluck('id')
            ->all();

        if ($matiereIds === [] && ! empty($enseignant->matiere)) {
            $legacy = mb_strtolower(trim((string) $enseignant->matiere));
            $matchedLegacyIds = Matiere::query()
                ->where('tenant_id', $tenantId)
                ->where(function ($q) use ($legacy) {
                    $q->whereRaw('LOWER(nom) = ?', [$legacy])
                        ->orWhereRaw('LOWER(code) = ?', [$legacy]);
                })
                ->pluck('id')
                ->all();
            $matiereIds = array_values(array_unique(array_map('intval', $matchedLegacyIds)));
        }

        $classeIds = Classe::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('id', array_unique(array_map('intval', (array) $request->input('classes', []))))
            ->pluck('id')
            ->all();

        $enseignant->matieres()->sync($matiereIds);
        $enseignant->classes()->sync($classeIds);
    }
}
