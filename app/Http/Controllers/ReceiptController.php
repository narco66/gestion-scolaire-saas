<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReceiptController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except('verify');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Receipt::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $q = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $receipts = Receipt::query()
            ->where('tenant_id', $tenantId)
            ->with(['eleve.classe', 'paiement', 'facture', 'issuedBy'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('receipt_number', 'like', "%{$q}%")
                        ->orWhere('verification_code', 'like', "%{$q}%")
                        ->orWhereHas('eleve', function ($eleveQuery) use ($q) {
                            $eleveQuery->where('nom', 'like', "%{$q}%")
                                ->orWhere('prenom', 'like', "%{$q}%")
                                ->orWhere('matricule', 'like', "%{$q}%");
                        });
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->paginate(20);

        // KPIs
        $base = Receipt::where('tenant_id', $tenantId);
        $totalRecus  = (clone $base)->count();
        $recusValides = (clone $base)->where('status', 'VALIDE')->count();
        $recusAnnules = (clone $base)->where('status', 'ANNULE')->count();
        $montantTotal = (clone $base)->where('status', 'VALIDE')->sum('amount_paid');

        return view('receipts.index', compact('receipts', 'q', 'status', 'totalRecus', 'recusValides', 'recusAnnules', 'montantTotal'));
    }

    public function show(Receipt $receipt)
    {
        $this->authorize('view', $receipt);

        $receipt->load([
            'eleve.classe',
            'facture',
            'paiement.allocations.invoiceItem.feeCategory',
            'issuedBy',
            'creditEntries',
        ]);

        return view('receipts.show', compact('receipt'));
    }

    public function imprimer(Receipt $receipt)
    {
        $this->authorize('view', $receipt);

        $receipt->load([
            'eleve.classe',
            'facture',
            'paiement.allocations.invoiceItem.feeCategory',
            'issuedBy',
            'creditEntries',
        ]);

        $pdf = Pdf::loadView('receipts.imprimer', compact('receipt'));

        return $pdf->stream('recu-'.$receipt->receipt_number.'.pdf');
    }

    public function verify(string $code)
    {
        $receipt = Receipt::query()
            ->with(['eleve.classe', 'facture', 'paiement'])
            ->where('verification_code', $code)
            ->first();

        return view('receipts.verify', compact('receipt', 'code'));
    }
}

