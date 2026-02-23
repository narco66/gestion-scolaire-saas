<?php

namespace App\Http\Controllers;

use App\Exports\PaiementsExport;
use App\Http\Requests\Paiement\CancelPaiementRequest;
use App\Models\BankAccount;
use App\Models\Cashbox;
use App\Models\Facture;
use App\Models\Paiement;
use App\Services\Finance\PaymentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;
use Maatwebsite\Excel\Facades\Excel;

class PaiementController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService)
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Paiement::class);

        $tenantId = Auth::user()->tenant_id;

        $query = Paiement::where('tenant_id', $tenantId)
            ->with('facture.eleve', 'receipt', 'reversals');

        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $q->where('transaction_reference', 'like', '%'.$request->q.'%')
                  ->orWhere('payer_name', 'like', '%'.$request->q.'%')
                  ->orWhereHas('facture', fn($f) => $f->where('numero', 'like', '%'.$request->q.'%'))
                  ->orWhereHas('facture.eleve', fn($e) => $e->where('nom', 'like', '%'.$request->q.'%')
                      ->orWhere('prenom', 'like', '%'.$request->q.'%'));
            });
        }
        if ($request->filled('mode')) {
            $query->where('mode', $request->mode);
        }
        if ($request->filled('annule')) {
            $request->annule === 'oui'
                ? $query->whereNotNull('cancelled_at')
                : $query->whereNull('cancelled_at');
        }

        $paiements = $query->orderByDesc('date_paiement')->paginate(20);

        // KPIs
        $now  = now();
        $base = Paiement::where('tenant_id', $tenantId);
        $totalPaiements   = (clone $base)->count();
        $paiementsValides = (clone $base)->whereNull('cancelled_at')->count();
        $paiementsAnnules = (clone $base)->whereNotNull('cancelled_at')->count();
        $montantTotal     = (clone $base)->whereNull('cancelled_at')->sum('montant');
        $montantMois      = (clone $base)->whereNull('cancelled_at')
            ->whereYear('date_paiement', $now->year)
            ->whereMonth('date_paiement', $now->month)
            ->sum('montant');

        if ($request->wantsJson()) {
            return response()->json($paiements);
        }

        return view('paiements.index', compact(
            'paiements', 'totalPaiements', 'paiementsValides', 'paiementsAnnules', 'montantTotal', 'montantMois'
        ));
    }

    public function create()
    {
        $this->authorize('create', Paiement::class);

        $tenantId = Auth::user()->tenant_id;
        $factures = Facture::where('tenant_id', $tenantId)->with('eleve')->get();
        $cashboxes = Cashbox::where('tenant_id', $tenantId)->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get();
        $bankAccounts = BankAccount::where('tenant_id', $tenantId)->where('is_active', true)->orderByDesc('is_default')->orderBy('bank_name')->get();

        return view('paiements.create', compact('factures', 'cashboxes', 'bankAccounts'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Paiement::class);

        $validated = $request->validate([
            'facture_id' => 'required|exists:factures,id',
            'montant' => 'required|numeric|min:0',
            'date_paiement' => 'required|date',
            'mode' => 'nullable|string|max:20',
            'statut' => 'nullable|string|max:20',
            'payer_name' => 'nullable|string|max:255',
            'transaction_reference' => 'nullable|string|max:120',
            'notes' => 'nullable|string',
            'cashbox_id' => 'nullable|integer|exists:cashboxes,id',
            'bank_account_id' => 'nullable|integer|exists:bank_accounts,id',
            'override_closed_period' => 'nullable|boolean',
            'override_reason' => 'nullable|string|max:1000',
        ]);

        $facture = Facture::where('tenant_id', Auth::user()->tenant_id)
            ->findOrFail((int) $validated['facture_id']);

        $paiement = $this->paymentService->recordForInvoice($facture, $validated, Auth::user());

        if ($request->wantsJson()) {
            return response()->json($paiement->load('receipt', 'allocations', 'creditEntries'), 201);
        }

        return redirect()->route('paiements.index')
            ->with('success', 'Paiement enregistre. Recu '.$paiement->receipt?->receipt_number.' genere automatiquement.');
    }

    public function show(Paiement $paiement)
    {
        $this->authorize('view', $paiement);

        if ($paiement->tenant_id !== Auth::user()->tenant_id) {
            abort(403, 'Acces non autorise.');
        }

        $paiement->load('facture.eleve', 'receipt', 'allocations.invoiceItem.feeCategory', 'creditEntries', 'reversals', 'cancelledBy');

        return view('paiements.show', compact('paiement'));
    }

    public function edit(Paiement $paiement)
    {
        $this->authorize('update', $paiement);

        if ($paiement->tenant_id !== Auth::user()->tenant_id) {
            abort(403, 'Acces non autorise.');
        }

        $factures = Facture::where('tenant_id', Auth::user()->tenant_id)->with('eleve')->get();
        $cashboxes = Cashbox::where('tenant_id', Auth::user()->tenant_id)->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get();
        $bankAccounts = BankAccount::where('tenant_id', Auth::user()->tenant_id)->where('is_active', true)->orderByDesc('is_default')->orderBy('bank_name')->get();

        return view('paiements.edit', compact('paiement', 'factures', 'cashboxes', 'bankAccounts'));
    }

    public function update(Request $request, Paiement $paiement)
    {
        $this->authorize('update', $paiement);

        if ($paiement->tenant_id !== Auth::user()->tenant_id) {
            abort(403, 'Acces non autorise.');
        }

        $validated = $request->validate([
            'facture_id' => 'required|exists:factures,id',
            'montant' => 'required|numeric|min:0',
            'date_paiement' => 'required|date',
            'mode' => 'nullable|string|max:20',
            'statut' => 'nullable|string|max:20',
            'cashbox_id' => 'nullable|integer|exists:cashboxes,id',
            'bank_account_id' => 'nullable|integer|exists:bank_accounts,id',
        ]);

        $paiement->update($validated);

        if ($request->wantsJson()) {
            return response()->json($paiement);
        }

        return redirect()->route('paiements.index')->with('success', 'Paiement modifie.');
    }

    public function destroy(Paiement $paiement)
    {
        $this->authorize('delete', $paiement);

        if ($paiement->tenant_id !== Auth::user()->tenant_id) {
            abort(403, 'Acces non autorise.');
        }

        $paiement->delete();

        if (request()->wantsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->route('paiements.index')->with('success', 'Paiement supprime.');
    }

    public function cancel(CancelPaiementRequest $request, Paiement $paiement)
    {
        $this->authorize('cancel', $paiement);

        if ($paiement->tenant_id !== Auth::user()->tenant_id) {
            abort(403, 'Acces non autorise.');
        }

        try {
            $this->paymentService->cancelPayment(
                $paiement,
                (string) $request->validated('cancellation_reason'),
                Auth::user()
            );
        } catch (RuntimeException $e) {
            return redirect()->route('paiements.show', $paiement)
                ->with('error', $e->getMessage());
        }

        return redirect()->route('paiements.show', $paiement)
            ->with('success', 'Paiement annule par ecriture inverse. Le recu associe est passe en ANNULE.');
    }

    public function totalParMois($mois)
    {
        return Paiement::where('tenant_id', Auth::user()->tenant_id)
            ->whereMonth('date_paiement', $mois)
            ->sum('montant');
    }

    public function totalParAnnee($annee)
    {
        return Paiement::where('tenant_id', Auth::user()->tenant_id)
            ->whereYear('date_paiement', $annee)
            ->sum('montant');
    }

    public function totalParPeriode($dateDebut, $dateFin)
    {
        return Paiement::where('tenant_id', Auth::user()->tenant_id)
            ->whereBetween('date_paiement', [$dateDebut, $dateFin])
            ->sum('montant');
    }

    public function totalParStatut($statut)
    {
        return Paiement::where('tenant_id', Auth::user()->tenant_id)
            ->where('statut', $statut)
            ->sum('montant');
    }

    public function statsMensuelles()
    {
        $stats = [];
        $annee = date('Y');

        for ($mois = 1; $mois <= 12; $mois++) {
            $stats[$mois] = Paiement::where('tenant_id', Auth::user()->tenant_id)
                ->whereYear('date_paiement', $annee)
                ->whereMonth('date_paiement', $mois)
                ->sum('montant');
        }

        return $stats;
    }

    public function exportExcel()
    {
        $tenantId = Auth::user()->tenant_id;

        return Excel::download(new PaiementsExport($tenantId), 'paiements.xlsx');
    }

    public function exportPdf()
    {
        $paiements = Paiement::where('tenant_id', Auth::user()->tenant_id)
            ->with('facture.eleve')
            ->orderByDesc('date_paiement')
            ->get();

        $pdf = Pdf::loadView('paiements.export_pdf', compact('paiements'));

        return $pdf->download('paiements.pdf');
    }

    public function dashboardPaiements()
    {
        $tenantId = Auth::user()->tenant_id;
        $annee = date('Y');
        $statsMensuelles = [];

        for ($mois = 1; $mois <= 12; $mois++) {
            $statsMensuelles[] = Paiement::where('tenant_id', $tenantId)
                ->whereYear('date_paiement', $annee)
                ->whereMonth('date_paiement', $mois)
                ->sum('montant');
        }

        $totalAnnuel = Paiement::where('tenant_id', $tenantId)
            ->whereYear('date_paiement', $annee)
            ->sum('montant');

        $totalValide = Paiement::where('tenant_id', $tenantId)
            ->where('statut', 'valide')
            ->whereYear('date_paiement', $annee)
            ->sum('montant');

        $totalRejete = Paiement::where('tenant_id', $tenantId)
            ->where('statut', 'rejete')
            ->whereYear('date_paiement', $annee)
            ->sum('montant');

        $parMode = Paiement::where('tenant_id', $tenantId)
            ->whereYear('date_paiement', $annee)
            ->selectRaw('mode, SUM(montant) as total')
            ->groupBy('mode')
            ->pluck('total', 'mode');

        return view('paiements.dashboard', compact(
            'statsMensuelles', 'totalAnnuel', 'totalValide', 'totalRejete', 'parMode'
        ));
    }
}
