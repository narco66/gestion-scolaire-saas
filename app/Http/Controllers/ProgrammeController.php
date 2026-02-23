<?php
namespace App\Http\Controllers;

use App\Http\Requests\Programme\StoreProgrammeRequest;
use App\Http\Requests\Programme\UpdateProgrammeRequest;

use App\Models\Programme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProgrammeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Programme::class);

        $programmes = Programme::where('tenant_id', Auth::user()->tenant_id)
            ->orderBy('matiere')
            ->paginate(20);

        if ($request->wantsJson()) return response()->json($programmes);
        return view('programmes.index', compact('programmes'));
    }

    public function create()
    {
        $this->authorize('create', Programme::class);

        return view('programmes.create');
    }

    public function store(StoreProgrammeRequest $request)
    {
        $this->authorize('create', Programme::class);
        $validated = $request->validated();
        $validated['tenant_id'] = Auth::user()->tenant_id;
        $programme = Programme::create($validated);

        if ($request->wantsJson()) return response()->json($programme, 201);
        return redirect()->route('programmes.index')->with('success', 'Programme créé.');
    }

    public function show(Programme $programme)
    {
        $this->authorize('view', $programme);
        return view('programmes.show', compact('programme'));
    }

    public function edit(Programme $programme)
    {
        $this->authorize('update', $programme);
        return view('programmes.edit', compact('programme'));
    }

    public function update(UpdateProgrammeRequest $request, Programme $programme)
    {
        $this->authorize('update', $programme);
        $validated = $request->validated();
        $programme->update($validated);

        if ($request->wantsJson()) return response()->json($programme);
        return redirect()->route('programmes.index')->with('success', 'Programme modifié.');
    }

    public function destroy(Programme $programme)
    {
        $this->authorize('delete', $programme);
        $programme->delete();

        if (request()->wantsJson()) return response()->json(null, 204);
        return redirect()->route('programmes.index')->with('success', 'Programme supprimé.');
    }
}
