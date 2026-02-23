<?php

namespace App\Http\Controllers;

use App\Http\Requests\Payroll\StoreSalaryAdvanceRequest;
use App\Models\BankAccount;
use App\Models\Cashbox;
use App\Models\Enseignant;
use App\Models\SalaryAdvance;
use App\Services\Finance\PayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class SalaryAdvanceController extends Controller
{
    public function __construct(private readonly PayrollService $payrollService)
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', SalaryAdvance::class);
        $tenantId = (int) Auth::user()->tenant_id;

        $advances = SalaryAdvance::query()
            ->where('tenant_id', $tenantId)
            ->with(['enseignant', 'cashbox', 'bankAccount'])
            ->orderByDesc('advance_date')->orderByDesc('id')
            ->paginate(20);

        return view('finance.salary-advances.index', compact('advances'));
    }

    public function create()
    {
        $this->authorize('create', SalaryAdvance::class);
        $tenantId = (int) Auth::user()->tenant_id;

        return view('finance.salary-advances.create', [
            'enseignants' => Enseignant::where('tenant_id', $tenantId)->orderBy('nom')->orderBy('prenom')->get(),
            'cashboxes' => Cashbox::where('tenant_id', $tenantId)->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'bankAccounts' => BankAccount::where('tenant_id', $tenantId)->where('is_active', true)->orderByDesc('is_default')->orderBy('bank_name')->get(),
        ]);
    }

    public function store(StoreSalaryAdvanceRequest $request)
    {
        $this->authorize('create', SalaryAdvance::class);
        $tenantId = (int) Auth::user()->tenant_id;
        $enseignant = Enseignant::where('tenant_id', $tenantId)->findOrFail((int) $request->validated('enseignant_id'));

        try {
            $advance = $this->payrollService->createAdvance($enseignant, $request->validated(), Auth::user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('salary-advances.index')->with('success', 'Avance de salaire enregistree ('.$advance->number.').');
    }
}

