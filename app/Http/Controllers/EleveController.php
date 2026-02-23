<?php

namespace App\Http\Controllers;

use App\Models\Eleve;
use App\Models\Famille;
use App\Models\Classe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class EleveController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        // $this->middleware('can:viewAny,App\Models\Eleve');
    }

    // Lister tous les élèves du tenant (avec recherche et filtre par classe)
    public function index(Request $request)
    {
        $this->authorize('viewAny', Eleve::class);

        $tenantId = Auth::user()->tenant_id;

        // Récupération des classes pour le filtre
        $classes = Classe::where('tenant_id', $tenantId)->orderBy('nom')->get();

        // Requête dynamique avec recherche/filtre
        $query = Eleve::where('tenant_id', $tenantId)->with(['famille', 'classe']);

        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $q->where('nom', 'like', '%' . $request->q . '%')
                  ->orWhere('prenom', 'like', '%' . $request->q . '%')
                  ->orWhereHas('famille', function ($f) use ($request) {
                      $f->where('nom', 'like', '%' . $request->q . '%');
                  });
            });
        }

        if ($request->filled('classe')) {
            $query->where('classe_id', $request->classe);
        }

        $eleves = $query->orderBy('nom')->paginate(20);

        if ($request->wantsJson()) {
            return response()->json($eleves);
        }

        // KPIs
        $baseQuery = Eleve::where('tenant_id', $tenantId);
        $totalEleves  = (clone $baseQuery)->count();
        $inscrits     = (clone $baseQuery)->where('etat_dossier', 'inscrit')->count();
        $enAttente    = (clone $baseQuery)->whereIn('etat_dossier', ['en_attente', 'en_cours', 'incomplet'])->count();
        $sansClasse   = (clone $baseQuery)->whereNull('classe_id')->count();

        // On transmet bien $classes à la vue
        return view('eleves.index', compact('eleves', 'classes', 'totalEleves', 'inscrits', 'enAttente', 'sansClasse'));
    }

    // Formulaire de création (web)
    public function create()
    {
        if ($response = $this->redirectIfUnauthorized(request(), 'create', Eleve::class, "Vous n'etes pas autorise a creer un eleve.")) {
            return $response;
        }

        $familles = Famille::where('tenant_id', Auth::user()->tenant_id)->get();
        $classes  = Classe::where('tenant_id', Auth::user()->tenant_id)->get();
        return view('eleves.create', compact('familles', 'classes'));
    }

    // Enregistrement d’un élève
    public function store(Request $request)
    {
        if ($response = $this->redirectIfUnauthorized($request, 'create', Eleve::class, "Vous n'etes pas autorise a creer un eleve.")) {
            return $response;
        }

        $validated = $request->validate([
            'nom'            => 'required|string|max:100',
            'prenom'         => 'required|string|max:100',
            'date_naissance' => 'required|date',
            'famille_id'     => 'required|exists:familles,id',
            'classe_id'      => 'nullable|exists:classes,id',
            'adresse'        => 'nullable|string',
            'etat_dossier'   => 'nullable|string|max:20'
        ]);
        $validated['tenant_id'] = Auth::user()->tenant_id;

        $eleve = Eleve::create($validated);

        if ($request->wantsJson()) {
            return response()->json($eleve, 201);
        }

        return redirect()->route('eleves.index')->with('success', 'Élève créé avec succès.');
    }

    // Affichage détaillé
    public function show(Eleve $eleve)
    {
        if ($response = $this->redirectIfUnauthorized(request(), 'view', $eleve, "Vous n'etes pas autorise a consulter cet eleve.")) {
            return $response;
        }
        $eleve->load(['famille', 'classe', 'bulletins', 'evaluations', 'absences', 'factures']);
        return view('eleves.show', compact('eleve'));
    }

    // Formulaire édition
    public function edit(Eleve $eleve)
    {
        if ($response = $this->redirectIfUnauthorized(request(), 'update', $eleve, "Vous n'etes pas autorise a modifier cet eleve.")) {
            return $response;
        }
        $familles = Famille::where('tenant_id', Auth::user()->tenant_id)->get();
        $classes  = Classe::where('tenant_id', Auth::user()->tenant_id)->get();
        return view('eleves.edit', compact('eleve', 'familles', 'classes'));
    }

    // Mise à jour
    public function update(Request $request, Eleve $eleve)
    {
        if ($response = $this->redirectIfUnauthorized($request, 'update', $eleve, "Vous n'etes pas autorise a modifier cet eleve.")) {
            return $response;
        }
        $validated = $request->validate([
            'nom'            => 'required|string|max:100',
            'prenom'         => 'required|string|max:100',
            'date_naissance' => 'required|date',
            'famille_id'     => 'required|exists:familles,id',
            'classe_id'      => 'nullable|exists:classes,id',
            'adresse'        => 'nullable|string',
            'etat_dossier'   => 'nullable|string|max:20'
        ]);
        $eleve->update($validated);

        if ($request->wantsJson()) {
            return response()->json($eleve);
        }
        return redirect()->route('eleves.index')->with('success', 'Élève modifié avec succès.');
    }

    // Suppression
    public function destroy(Eleve $eleve)
    {
        if ($response = $this->redirectIfUnauthorized(request(), 'delete', $eleve, "Vous n'etes pas autorise a supprimer cet eleve.")) {
            return $response;
        }
        $eleve->delete();

        if (request()->wantsJson()) {
            return response()->json(null, 204);
        }
        return redirect()->route('eleves.index')->with('success', 'Élève supprimé.');
    }
    private function redirectIfUnauthorized(Request $request, string $ability, mixed $arguments, string $message)
    {
        if (Gate::allows($ability, $arguments)) {
            return null;
        }

        if ($request->wantsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return redirect()->route('eleves.index')->with('error', $message);
    }
}

