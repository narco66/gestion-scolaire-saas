<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Expense\CancelExpenseRequest;
use App\Http\Requests\Expense\StoreExpenseRequest;
use App\Http\Requests\Finance\StoreFinancePaymentRequest;
use App\Http\Requests\Finance\StoreFinancialPeriodRequest;
use App\Http\Requests\Finance\StorePaymentReminderRequest;
use App\Http\Requests\Finance\UpdateFinancialPeriodStatusRequest;
use App\Http\Requests\Paiement\CancelPaiementRequest;
use App\Models\CashMovement;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Expense;
use App\Models\Facture;
use App\Models\FinancialPeriod;
use App\Models\Paiement;
use App\Models\Receipt;
use App\Services\Finance\ExpenseService;
use App\Services\Finance\FinancialPeriodService;
use App\Services\Finance\FinanceDashboardService;
use App\Services\Finance\PaymentService;
use App\Services\Finance\PaymentReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class FinanceController extends Controller
{
    public function __construct(
        private readonly FinanceDashboardService $dashboardService,
        private readonly PaymentReminderService $paymentReminderService,
        private readonly PaymentService $paymentService,
        private readonly ExpenseService $expenseService,
        private readonly FinancialPeriodService $financialPeriodService,
    ) {}

    public function classSummaries(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Paiement::class);

        $tenantId = (int) $request->user()->tenant_id;
        $data = $this->dashboardService->classSummaries($tenantId)->map(function (array $row) {
            return [
                'classe' => [
                    'id' => $row['classe']->id,
                    'nom' => $row['classe']->nom,
                    'niveau' => $row['classe']->niveau,
                    'annee_scolaire' => $row['classe']->annee_scolaire,
                ],
                'eleves_count' => $row['eleves_count'],
                'expected_amount' => $row['expected_amount'],
                'paid_allocated_amount' => $row['paid_allocated_amount'],
                'remaining_amount' => $row['remaining_amount'],
                'credit_amount' => $row['credit_amount'],
                'recovery_rate' => $row['recovery_rate'],
                'status_counts' => $row['status_counts'],
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    public function classDetail(Request $request, Classe $classe): JsonResponse
    {
        $this->authorize('viewAny', Paiement::class);
        $this->ensureSameTenant((int) $request->user()->tenant_id, (int) $classe->tenant_id);

        $result = $this->dashboardService->classDetail($classe);

        return response()->json([
            'data' => [
                'classe' => [
                    'id' => $classe->id,
                    'nom' => $classe->nom,
                    'niveau' => $classe->niveau,
                ],
                'totals' => $result['totals'],
                'students' => collect($result['students'])->map(fn ($row) => [
                    'eleve' => [
                        'id' => $row['eleve']->id,
                        'matricule' => $row['eleve']->matricule,
                        'nom' => $row['eleve']->nom,
                        'prenom' => $row['eleve']->prenom,
                    ],
                    'expected_amount' => $row['expected_amount'],
                    'paid_allocated_amount' => $row['paid_allocated_amount'],
                    'remaining_amount' => $row['remaining_amount'],
                    'credit_balance' => $row['credit_balance'],
                    'status' => $row['status'],
                ])->values(),
            ],
        ]);
    }

    public function studentDetail(Request $request, Eleve $eleve): JsonResponse
    {
        $this->authorize('viewAny', Paiement::class);
        $this->ensureSameTenant((int) $request->user()->tenant_id, (int) $eleve->tenant_id);

        $result = $this->dashboardService->studentDetail($eleve);

        return response()->json([
            'data' => [
                'eleve' => [
                    'id' => $result['eleve']->id,
                    'matricule' => $result['eleve']->matricule,
                    'nom' => $result['eleve']->nom,
                    'prenom' => $result['eleve']->prenom,
                    'classe' => $result['eleve']->classe?->nom,
                ],
                'summary' => $result['summary'],
                'debts_by_category' => $result['debts_by_category']->values(),
                'payments' => $result['payments']->map(fn ($payment) => [
                    'id' => $payment->id,
                    'date_paiement' => optional($payment->date_paiement)->toDateString(),
                    'montant' => (float) $payment->montant,
                    'mode' => $payment->mode,
                    'statut' => $payment->cancelled_at ? 'annule' : $payment->statut,
                    'facture' => $payment->facture?->numero,
                    'receipt' => $payment->receipt?->receipt_number,
                    'allocated_amount' => (float) $payment->allocations->sum('amount'),
                ])->values(),
            ],
        ]);
    }

    public function receipts(Request $request): JsonResponse
    {
        $this->authorize('viewAny', \App\Models\Receipt::class);

        $tenantId = (int) $request->user()->tenant_id;
        $perPage = max(1, min(100, (int) $request->query('per_page', 20)));
        $status = (string) $request->query('status', '');

        $receipts = Receipt::query()
            ->where('tenant_id', $tenantId)
            ->with(['eleve', 'facture', 'paiement'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('issued_at')
            ->paginate($perPage);

        return response()->json($receipts);
    }

    public function cashMovements(Request $request): JsonResponse
    {
        $this->authorize('viewAny', CashMovement::class);

        $tenantId = (int) $request->user()->tenant_id;
        $perPage = max(1, min(100, (int) $request->query('per_page', 20)));
        $type = (string) $request->query('type', '');

        $movements = CashMovement::query()
            ->where('tenant_id', $tenantId)
            ->with(['cashbox', 'bankAccount', 'paiement.receipt', 'eleve'])
            ->when($type !== '', fn ($q) => $q->where('movement_type', $type))
            ->orderByDesc('movement_date')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json($movements);
    }

    public function reminders(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Paiement::class);
        $tenantId = (int) $request->user()->tenant_id;
        $classeId = $request->filled('classe_id') ? (int) $request->query('classe_id') : null;
        $historyLimit = max(1, min(100, (int) $request->query('history_limit', 20)));

        $overdues = $this->paymentReminderService->overdueStudents($tenantId, $classeId);
        $history = $this->paymentReminderService->remindersHistory($tenantId)
            ->limit($historyLimit)
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'eleve_id' => $item->eleve_id,
                'eleve' => trim(($item->eleve?->nom ?? '').' '.($item->eleve?->prenom ?? '')),
                'channel' => $item->channel,
                'recipient' => $item->recipient,
                'status' => $item->status,
                'sent_at' => optional($item->sent_at)->toIso8601String(),
                'facture' => $item->facture?->numero,
            ]);

        return response()->json([
            'data' => [
                'overdues' => $overdues->values(),
                'history' => $history->values(),
            ],
        ]);
    }

    public function expenses(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Expense::class);

        $tenantId = (int) $request->user()->tenant_id;
        $perPage = max(1, min(100, (int) $request->query('per_page', 20)));
        $status = (string) $request->query('status', '');

        $expenses = Expense::query()
            ->where('tenant_id', $tenantId)
            ->with(['category', 'cashbox', 'bankAccount'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json($expenses);
    }

    public function periods(Request $request): JsonResponse
    {
        $this->authorize('viewAny', FinancialPeriod::class);

        $tenantId = (int) $request->user()->tenant_id;
        $status = (string) $request->query('status', '');
        $scope = (string) $request->query('scope', '');
        $perPage = max(1, min(100, (int) $request->query('per_page', 20)));

        $periods = FinancialPeriod::query()
            ->where('tenant_id', $tenantId)
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($scope !== '', fn ($q) => $q->where('scope', $scope))
            ->with(['schoolYear', 'academicPeriod'])
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json($periods);
    }

    public function createPeriod(StoreFinancialPeriodRequest $request): JsonResponse
    {
        $this->authorize('create', FinancialPeriod::class);
        $period = $this->financialPeriodService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Periode financiere enregistree.',
            'data' => $period->load(['schoolYear', 'academicPeriod']),
        ], 201);
    }

    public function closePeriod(UpdateFinancialPeriodStatusRequest $request, FinancialPeriod $financialPeriod): JsonResponse
    {
        $this->authorize('close', $financialPeriod);
        $this->ensureSameTenant((int) $request->user()->tenant_id, (int) $financialPeriod->tenant_id);

        try {
            $period = $this->financialPeriodService->close($financialPeriod, (string) $request->validated('reason'), $request->user());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Periode financiere cloturee.',
            'data' => $period,
        ]);
    }

    public function reopenPeriod(UpdateFinancialPeriodStatusRequest $request, FinancialPeriod $financialPeriod): JsonResponse
    {
        $this->authorize('reopen', $financialPeriod);
        $this->ensureSameTenant((int) $request->user()->tenant_id, (int) $financialPeriod->tenant_id);

        try {
            $period = $this->financialPeriodService->reopen($financialPeriod, (string) $request->validated('reason'), $request->user());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Periode financiere reouverte.',
            'data' => $period,
        ]);
    }

    public function createPayment(StoreFinancePaymentRequest $request): JsonResponse
    {
        $this->authorize('create', Paiement::class);

        $facture = Facture::query()
            ->where('tenant_id', (int) $request->user()->tenant_id)
            ->findOrFail((int) $request->validated('facture_id'));

        try {
            $paiement = $this->paymentService->recordForInvoice($facture, $request->validated(), $request->user());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Paiement enregistre. Recu genere automatiquement.',
            'data' => $paiement->load(['receipt', 'allocations', 'creditEntries', 'facture.eleve']),
        ], 201);
    }

    public function cancelPayment(CancelPaiementRequest $request, Paiement $paiement): JsonResponse
    {
        $this->authorize('cancel', $paiement);
        $this->ensureSameTenant((int) $request->user()->tenant_id, (int) $paiement->tenant_id);

        try {
            $cancelled = $this->paymentService->cancelPayment(
                $paiement,
                (string) $request->validated('cancellation_reason'),
                $request->user()
            );
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Paiement annule par ecriture inverse.',
            'data' => $cancelled->load(['receipt', 'reversals', 'facture']),
        ]);
    }

    public function createExpense(StoreExpenseRequest $request): JsonResponse
    {
        $this->authorize('create', Expense::class);

        try {
            $expense = $this->expenseService->create($request->validated(), $request->user());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Depense enregistree.',
            'data' => $expense->load(['category', 'cashbox', 'bankAccount']),
        ], 201);
    }

    public function cancelExpense(CancelExpenseRequest $request, Expense $expense): JsonResponse
    {
        $this->authorize('cancel', $expense);
        $this->ensureSameTenant((int) $request->user()->tenant_id, (int) $expense->tenant_id);

        try {
            $expense = $this->expenseService->cancel(
                $expense,
                (string) $request->validated('cancellation_reason'),
                $request->user()
            );
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Depense annulee.',
            'data' => $expense->load(['category', 'cashbox', 'bankAccount']),
        ]);
    }

    public function createReminder(StorePaymentReminderRequest $request, Eleve $eleve): JsonResponse
    {
        $this->authorize('viewAny', Paiement::class);
        $this->ensureSameTenant((int) $request->user()->tenant_id, (int) $eleve->tenant_id);

        $reminder = $this->paymentReminderService->createManualReminder(
            $eleve->loadMissing('famille'),
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'message' => $reminder->status === 'queued'
                ? 'Relance mise en file.'
                : 'Relance enregistree.',
            'data' => $reminder->load(['eleve', 'facture']),
        ], 201);
    }

    private function ensureSameTenant(int $userTenantId, int $resourceTenantId): void
    {
        abort_if($userTenantId !== $resourceTenantId, 403, 'Acces non autorise.');
    }
}
