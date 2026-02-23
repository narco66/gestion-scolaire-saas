<?php

namespace App\Http\Controllers;

use App\Http\Requests\Facture\StoreFactureRequest;
use App\Http\Requests\Facture\UpdateFactureRequest;
use App\Exports\FacturesExport;
use App\Models\Facture;
use App\Models\Eleve;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class FactureController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Facture::class);

        $tenantId = Auth::user()->tenant_id;

        $query = Facture::where('tenant_id', $tenantId)->with('eleve');

        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $q->where('numero', 'like', '%'.$request->q.'%')
                  ->orWhereHas('eleve', fn($e) => $e->where('nom', 'like', '%'.$request->q.'%')
                      ->orWhere('prenom', 'like', '%'.$request->q.'%'));
            });
        }
        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        $factures = $query->orderByDesc('date_emission')->paginate(20);

        // KPIs
        $base = Facture::where('tenant_id', $tenantId);
        $totalFactures   = (clone $base)->count();
        $facPayees       = (clone $base)->where('statut', 'payee')->count();
        $facImpayees     = (clone $base)->where('statut', 'impayee')->count();
        $facPartielles   = (clone $base)->where('statut', 'partielle')->count();
        $montantImpaye   = (clone $base)->where('statut', 'impayee')->sum('montant');

        if ($request->wantsJson()) return response()->json($factures);
        return view('factures.index', compact(
            'factures', 'totalFactures', 'facPayees', 'facImpayees', 'facPartielles', 'montantImpaye'
        ));
    }

    public function create()
    {
        $this->authorize('create', Facture::class);

        $eleves = Eleve::where('tenant_id', Auth::user()->tenant_id)->get();
        return view('factures.create', compact('eleves'));
    }

    public function store(StoreFactureRequest $request)
    {
        $this->authorize('create', Facture::class);

        $validated = $request->validated();
        $validated['tenant_id'] = Auth::user()->tenant_id;
        $facture = Facture::create($validated);

        if ($request->wantsJson()) return response()->json($facture, 201);
        return redirect()->route('factures.index')->with('success', 'Facture créée.');
    }

    public function show(Facture $facture)
    {
        $this->authorize('view', $facture);
        $facture->load('eleve', 'paiements');
        return view('factures.show', compact('facture'));
    }

    public function edit(Facture $facture)
    {
        $this->authorize('update', $facture);
        $eleves = Eleve::where('tenant_id', Auth::user()->tenant_id)->get();
        return view('factures.edit', compact('facture', 'eleves'));
    }

    public function update(UpdateFactureRequest $request, Facture $facture)
    {
        $this->authorize('update', $facture);
        $validated = $request->validated();
        $facture->update($validated);

        if ($request->wantsJson()) return response()->json($facture);
        return redirect()->route('factures.index')->with('success', 'Facture modifiée.');
    }

    public function destroy(Facture $facture)
    {
        $this->authorize('delete', $facture);
        $facture->delete();

        if (request()->wantsJson()) return response()->json(null, 204);
        return redirect()->route('factures.index')->with('success', 'Facture supprimée.');
    }
    public function imprimer(Facture $facture)
    {
        $this->authorize('view', $facture);

        $facture->load('eleve', 'paiements');
        $pdf = Pdf::loadView('factures.imprimer', compact('facture'));

        return $pdf->stream('facture-'.$facture->id.'.pdf');
    }

    public function export(string $format)
    {
        $this->authorize('viewAny', Facture::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $format = strtolower($format);

        if (in_array($format, ['xlsx', 'excel'], true)) {
            return Excel::download(new FacturesExport($tenantId), 'factures.xlsx');
        }

        if ($format === 'pdf') {
            $factures = Facture::where('tenant_id', $tenantId)
                ->with('eleve')
                ->orderByDesc('date_emission')
                ->get();

            $pdf = Pdf::loadView('factures.export', compact('factures'));

            return $pdf->download('factures.pdf');
        }

        abort(404, 'Format non supporte.');
    }
}

