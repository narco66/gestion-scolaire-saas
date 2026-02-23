<?php

namespace App\Http\Controllers;

use App\Http\Requests\Facture\GenerateClassInvoicesRequest;
use App\Models\AcademicPeriod;
use App\Models\Classe;
use App\Models\Facture;
use App\Models\SchoolYear;
use App\Services\Finance\InvoiceGenerationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FinanceInvoiceGenerationController extends Controller
{
    public function __construct(private readonly InvoiceGenerationService $invoiceGenerationService)
    {
        $this->middleware('auth');
    }

    public function create(): View
    {
        $this->authorize('create', Facture::class);

        $tenantId = (int) Auth::user()->tenant_id;

        return view('finance.invoice-generation.create', [
            'classes' => Classe::query()->where('tenant_id', $tenantId)->orderBy('nom')->get(),
            'schoolYears' => SchoolYear::query()->where('tenant_id', $tenantId)->orderByDesc('start_date')->get(),
            'academicPeriods' => AcademicPeriod::query()->where('tenant_id', $tenantId)->orderByDesc('start_date')->get(),
        ]);
    }

    public function store(GenerateClassInvoicesRequest $request)
    {
        $this->authorize('create', Facture::class);

        $data = $request->validated();
        $classe = Classe::query()
            ->where('tenant_id', Auth::user()->tenant_id)
            ->findOrFail((int) $data['classe_id']);

        $summary = $this->invoiceGenerationService->generateForClass($classe, $data, Auth::user());

        return redirect()
            ->route('finance.invoices.generate.create')
            ->with('success', sprintf(
                'Generation terminee: %d facture(s), %d ligne(s), %d doublon(s) ignores, total %s CFA.',
                $summary['invoices_created'],
                $summary['items_created'],
                $summary['duplicate_items_skipped'],
                number_format((float) $summary['total_amount'], 0, ',', ' ')
            ))
            ->with('generation_summary', $summary);
    }
}

