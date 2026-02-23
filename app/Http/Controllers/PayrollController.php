<?php

namespace App\Http\Controllers;

use App\Http\Requests\Payroll\GeneratePayrollRequest;
use App\Http\Requests\Payroll\StoreSalaryPaymentRequest;
use App\Models\BankAccount;
use App\Models\Cashbox;
use App\Models\Enseignant;
use App\Models\Payroll;
use App\Models\SchoolYear;
use App\Services\Finance\PayrollPayslipPdfService;
use App\Services\Finance\PayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class PayrollController extends Controller
{
    public function __construct(
        private readonly PayrollService $payrollService,
        private readonly PayrollPayslipPdfService $payslipPdfService
    )
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Payroll::class);
        $tenantId = (int) Auth::user()->tenant_id;
        $status = (string) $request->query('status', '');

        $payrolls = Payroll::query()
            ->where('tenant_id', $tenantId)
            ->with(['enseignant', 'schoolYear'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('period_year')->orderByDesc('period_month')->orderByDesc('id')
            ->paginate(20);

        return view('finance.payrolls.index', compact('payrolls', 'status'));
    }

    public function create()
    {
        $this->authorize('create', Payroll::class);
        $tenantId = (int) Auth::user()->tenant_id;

        return view('finance.payrolls.create', [
            'enseignants' => Enseignant::where('tenant_id', $tenantId)->orderBy('nom')->orderBy('prenom')->get(),
            'schoolYears' => SchoolYear::where('tenant_id', $tenantId)->orderByDesc('start_date')->get(),
        ]);
    }

    public function store(GeneratePayrollRequest $request)
    {
        $this->authorize('create', Payroll::class);
        $tenantId = (int) Auth::user()->tenant_id;
        $data = $request->validated();

        $enseignant = Enseignant::where('tenant_id', $tenantId)->findOrFail((int) $data['enseignant_id']);

        try {
            $payroll = $this->payrollService->generateMonthlyPayroll($enseignant, $data, Auth::user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('payrolls.show', $payroll)->with('success', 'Bulletin de paie genere.');
    }

    public function show(Payroll $payroll)
    {
        $this->authorize('view', $payroll);
        $payroll->load(['enseignant', 'schoolYear', 'payments.cashbox', 'payments.bankAccount', 'advanceSettlements.advance']);
        $tenantId = (int) Auth::user()->tenant_id;
        $cashboxes = Cashbox::where('tenant_id', $tenantId)->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get();
        $bankAccounts = BankAccount::where('tenant_id', $tenantId)->where('is_active', true)->orderByDesc('is_default')->orderBy('bank_name')->get();

        return view('finance.payrolls.show', compact('payroll', 'cashboxes', 'bankAccounts'));
    }

    public function pay(StoreSalaryPaymentRequest $request, Payroll $payroll)
    {
        $this->authorize('pay', $payroll);
        try {
            $payment = $this->payrollService->payPayroll($payroll, $request->validated(), Auth::user());
        } catch (RuntimeException $e) {
            return redirect()->route('payrolls.show', $payroll)->with('error', $e->getMessage());
        }

        return redirect()->route('payrolls.show', $payroll)->with('success', 'Paiement de salaire enregistre ('.$payment->number.').');
    }

    public function print(Payroll $payroll)
    {
        $this->authorize('view', $payroll);
        return $this->payslipPdfService->download($payroll, Auth::user());
    }
}
