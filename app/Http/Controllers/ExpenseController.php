<?php

namespace App\Http\Controllers;

use App\Http\Requests\Expense\CancelExpenseRequest;
use App\Http\Requests\Expense\StoreExpenseRequest;
use App\Models\BankAccount;
use App\Models\Cashbox;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\Finance\ExpenseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class ExpenseController extends Controller
{
    public function __construct(private readonly ExpenseService $expenseService)
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Expense::class);
        $tenantId = (int) Auth::user()->tenant_id;
        $status = (string) $request->query('status', '');

        $expenses = Expense::query()
            ->where('tenant_id', $tenantId)
            ->with(['category', 'cashbox', 'bankAccount', 'creator'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('expense_date')->orderByDesc('id')
            ->paginate(20);

        // KPIs
        $now  = now();
        $base = Expense::where('tenant_id', $tenantId);
        $totalDepenses  = (clone $base)->count();
        $montantTotal   = (clone $base)->where('status', 'valide')->sum('amount');
        $montantMois    = (clone $base)->where('status', 'valide')
            ->whereYear('expense_date', $now->year)->whereMonth('expense_date', $now->month)->sum('amount');
        $categories     = ExpenseCategory::where('tenant_id', $tenantId)->where('is_active', true)->orderBy('name')->get();

        return view('finance.expenses.index', compact('expenses', 'status', 'totalDepenses', 'montantTotal', 'montantMois', 'categories'));
    }

    public function create()
    {
        $this->authorize('create', Expense::class);
        $tenantId = (int) Auth::user()->tenant_id;
        return view('finance.expenses.create', [
            'categories' => ExpenseCategory::where('tenant_id', $tenantId)->where('is_active', true)->orderBy('name')->get(),
            'cashboxes' => Cashbox::where('tenant_id', $tenantId)->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'bankAccounts' => BankAccount::where('tenant_id', $tenantId)->where('is_active', true)->orderByDesc('is_default')->orderBy('bank_name')->get(),
        ]);
    }

    public function store(StoreExpenseRequest $request)
    {
        $this->authorize('create', Expense::class);

        try {
            $expense = $this->expenseService->create($request->validated(), Auth::user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('expenses.show', $expense)->with('success', 'Depense enregistree et mouvement de tresorerie cree.');
    }

    public function show(Expense $expense)
    {
        $this->authorize('view', $expense);
        $expense->load(['category', 'cashbox', 'bankAccount', 'creator', 'cancelledBy']);
        $movements = \App\Models\CashMovement::where('source_type', Expense::class)->where('source_id', $expense->id)->latest('id')->get();
        return view('finance.expenses.show', compact('expense', 'movements'));
    }

    public function cancel(CancelExpenseRequest $request, Expense $expense)
    {
        $this->authorize('cancel', $expense);
        try {
            $this->expenseService->cancel($expense, (string) $request->validated('cancellation_reason'), Auth::user());
        } catch (RuntimeException $e) {
            return redirect()->route('expenses.show', $expense)->with('error', $e->getMessage());
        }
        return redirect()->route('expenses.show', $expense)->with('success', 'Depense annulee. Mouvement inverse enregistre.');
    }
}

