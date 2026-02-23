<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Paiement;
use App\Services\Finance\FinanceDashboardService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class FinanceDashboardController extends Controller
{
    public function __construct(private readonly FinanceDashboardService $dashboardService)
    {
        $this->middleware('auth');
    }

    public function classes()
    {
        $this->authorize('viewAny', Paiement::class);

        $tenantId = (int) Auth::user()->tenant_id;
        $summaries = $this->dashboardService->classSummaries($tenantId);

        return view('finance.dashboard.classes', compact('summaries'));
    }

    public function classe(Classe $classe)
    {
        $this->authorize('viewAny', Paiement::class);
        $this->ensureSameTenant((int) $classe->tenant_id);

        $data = $this->dashboardService->classDetail($classe);

        return view('finance.dashboard.classe', $data);
    }

    public function eleve(Eleve $eleve)
    {
        $this->authorize('viewAny', Paiement::class);
        $this->ensureSameTenant((int) $eleve->tenant_id);

        $data = $this->dashboardService->studentDetail($eleve);

        return view('finance.dashboard.eleve', $data);
    }

    public function exportElevePdf(Eleve $eleve)
    {
        $this->authorize('viewAny', Paiement::class);
        $this->ensureSameTenant((int) $eleve->tenant_id);

        $data = $this->dashboardService->studentDetail($eleve);
        $pdf = Pdf::loadView('finance.dashboard.eleve_pdf', $data);

        return $pdf->download('etat-financier-eleve-'.$eleve->id.'.pdf');
    }

    private function ensureSameTenant(int $resourceTenantId): void
    {
        if ((int) Auth::user()->tenant_id !== $resourceTenantId) {
            throw new AccessDeniedHttpException('Acces non autorise.');
        }
    }
}
