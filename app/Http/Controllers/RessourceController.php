<?php
namespace App\Http\Controllers;

use App\Http\Requests\Ressource\StoreRessourceRequest;
use App\Http\Requests\Ressource\UpdateRessourceRequest;

use App\Models\Ressource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RessourceController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Ressource::class);

        $ressources = Ressource::where('tenant_id', Auth::user()->tenant_id)
            ->orderBy('nom')
            ->paginate(30);

        if ($request->wantsJson()) return response()->json($ressources);
        return view('ressources.index', compact('ressources'));
    }

    public function create()
    {
        $this->authorize('create', Ressource::class);

        return view('ressources.create');
    }

    public function store(StoreRessourceRequest $request)
    {
        $this->authorize('create', Ressource::class);
        $validated = $request->validated();
        $validated['tenant_id'] = Auth::user()->tenant_id;
        $ressource = Ressource::create($validated);

        if ($request->wantsJson()) return response()->json($ressource, 201);
        return redirect()->route('ressources.index')->with('success', 'Ressource créée.');
    }

    public function show(Ressource $ressource)
    {
        $this->authorize('view', $ressource);
        return view('ressources.show', compact('ressource'));
    }

    public function edit(Ressource $ressource)
    {
        $this->authorize('update', $ressource);
        return view('ressources.edit', compact('ressource'));
    }

    public function update(UpdateRessourceRequest $request, Ressource $ressource)
    {
        $this->authorize('update', $ressource);
        $validated = $request->validated();
        $ressource->update($validated);

        if ($request->wantsJson()) return response()->json($ressource);
        return redirect()->route('ressources.index')->with('success', 'Ressource modifiée.');
    }

    public function destroy(Ressource $ressource)
    {
        $this->authorize('delete', $ressource);
        $ressource->delete();

        if (request()->wantsJson()) return response()->json(null, 204);
        return redirect()->route('ressources.index')->with('success', 'Ressource supprimée.');
    }
}
