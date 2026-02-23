<?php

namespace App\Http\Controllers;

use App\Exports\MatieresExport;
use App\Http\Requests\Matiere\StoreMatiereRequest;
use App\Http\Requests\Matiere\UpdateMatiereRequest;
use App\Models\Matiere;
use App\Models\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class MatiereController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Matiere::class);

        $tenantId = $this->resolveTenantId();

        $query = Matiere::where('tenant_id', $tenantId);

        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $q->where('nom', 'like', '%'.$request->q.'%')
                  ->orWhere('code', 'like', '%'.$request->q.'%');
            });
        }

        $matieres = $query->orderBy('nom')->paginate(20);

        // KPIs
        $base = Matiere::where('tenant_id', $tenantId);
        $totalMatieres  = (clone $base)->count();
        $avecCoeffPlus  = (clone $base)->where('coefficient', '>', 1)->count();
        $coeffMoyen     = round((float)(clone $base)->avg('coefficient'), 1);

        if ($request->wantsJson()) {
            return response()->json($matieres);
        }

        return view('matieres.index', compact('matieres', 'totalMatieres', 'avecCoeffPlus', 'coeffMoyen'));
    }

    public function create()
    {
        $this->authorize('create', Matiere::class);

        return view('matieres.create');
    }

    public function store(StoreMatiereRequest $request)
    {
        $this->authorize('create', Matiere::class);

        $validated = $request->validated();

        $validated['tenant_id'] = $this->resolveTenantId();
        $matiere = Matiere::create($validated);

        if ($request->wantsJson()) {
            return response()->json($matiere, 201);
        }

        return redirect()->route('matieres.index')->with('success', 'Matiere creee avec succes.');
    }

    public function show(Matiere $matiere)
    {
        $this->authorize('view', $matiere);

        return view('matieres.show', compact('matiere'));
    }

    public function edit(Matiere $matiere)
    {
        $this->authorize('update', $matiere);

        return view('matieres.edit', compact('matiere'));
    }

    public function update(UpdateMatiereRequest $request, Matiere $matiere)
    {
        $this->authorize('update', $matiere);

        $validated = $request->validated();

        $validated['tenant_id'] = $matiere->tenant_id;
        $matiere->update($validated);

        if ($request->wantsJson()) {
            return response()->json($matiere);
        }

        return redirect()->route('matieres.index')->with('success', 'Matiere modifiee avec succes.');
    }

    public function destroy(Matiere $matiere)
    {
        $this->authorize('delete', $matiere);

        if (method_exists($matiere, 'enseignants')) {
            $matiere->enseignants()->detach();
        }

        $matiere->delete();

        if (request()->wantsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->route('matieres.index')->with('success', 'Matiere supprimee avec succes.');
    }

    public function exportExcel()
    {
        $this->authorize('viewAny', Matiere::class);

        return Excel::download(new MatieresExport($this->resolveTenantId()), 'matieres.xlsx');
    }

    public function exportPdf()
    {
        $this->authorize('viewAny', Matiere::class);

        $matieres = Matiere::query()
            ->where('tenant_id', $this->resolveTenantId())
            ->orderBy('nom')
            ->get();

        $pdf = Pdf::loadView('matieres.export_pdf', compact('matieres'));

        return $pdf->download('matieres.pdf');
    }

    private function resolveTenantId(): int
    {
        $user = Auth::user();
        $tenantId = $user?->tenant_id
            ?? Tenant::query()->where('actif', true)->value('id')
            ?? Tenant::query()->value('id');

        if (! $tenantId) {
            throw ValidationException::withMessages([
                'tenant' => "Aucun tenant disponible. Creez d'abord un etablissement.",
            ]);
        }

        if ($user && ! $user->tenant_id) {
            $user->tenant_id = $tenantId;
            $user->saveQuietly();
        }

        return (int) $tenantId;
    }
}
