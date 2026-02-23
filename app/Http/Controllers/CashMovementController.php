<?php

namespace App\Http\Controllers;

use App\Models\CashMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CashMovementController extends Controller
{
    public function __construct() { $this->middleware('auth'); }

    public function index(Request $request)
    {
        $this->authorize('viewAny', CashMovement::class);
        $tenantId = (int) Auth::user()->tenant_id;
        $type = (string) $request->query('type', '');

        $movements = CashMovement::query()
            ->where('tenant_id', $tenantId)
            ->with(['cashbox', 'bankAccount', 'paiement.receipt', 'eleve'])
            ->when($type !== '', fn ($q) => $q->where('movement_type', $type))
            ->orderByDesc('movement_date')->orderByDesc('id')
            ->paginate(30);

        // KPIs
        $base = CashMovement::where('tenant_id', $tenantId);
        $entrees  = (clone $base)->whereIn('movement_type', ['encaissement','transfert_entree'])->sum('amount');
        $sorties  = (clone $base)->whereIn('movement_type', ['decaissement','transfert_sortie'])->sum('amount');
        $soldeNet = $entrees - $sorties;
        $totalMvt = (clone $base)->count();

        return view('finance.cash-movements.index', compact('movements', 'type', 'entrees', 'sorties', 'soldeNet', 'totalMvt'));
    }
}

