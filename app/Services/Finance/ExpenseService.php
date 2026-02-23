<?php

namespace App\Services\Finance;

use App\Models\BankAccount;
use App\Models\CashMovement;
use App\Models\Cashbox;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ExpenseService
{
    public function __construct(
        private readonly FinancialPeriodService $financialPeriodService,
    ) {}

    public function create(array $payload, User $actor): Expense
    {
        return DB::transaction(function () use ($payload, $actor): Expense {
            $tenantId = (int) $actor->tenant_id;
            $cashboxId = $payload['cashbox_id'] ?? null;
            $bankAccountId = $payload['bank_account_id'] ?? null;

            if (! $cashboxId && ! $bankAccountId) {
                throw new RuntimeException('Selectionnez une caisse ou un compte.');
            }

            $this->financialPeriodService->assertDateWritable(
                $tenantId,
                $payload['expense_date'],
                'expenses',
                $actor,
                [
                    'override_closed_period' => $payload['override_closed_period'] ?? false,
                    'override_reason' => $payload['override_reason'] ?? null,
                    'operation' => 'expense_create',
                ]
            );

            $expense = Expense::create([
                'tenant_id' => $tenantId,
                'expense_category_id' => $payload['expense_category_id'] ?? null,
                'cashbox_id' => $cashboxId,
                'bank_account_id' => $bankAccountId,
                'number' => $this->generateNumber($tenantId),
                'expense_date' => $payload['expense_date'],
                'amount' => $payload['amount'],
                'currency' => $payload['currency'] ?? 'XOF',
                'status' => 'valide',
                'vendor_name' => $payload['vendor_name'] ?? null,
                'payment_mode' => $payload['payment_mode'] ?? null,
                'reference' => $payload['reference'] ?? null,
                'description' => $payload['description'] ?? null,
                'created_by_user_id' => $actor->id,
                'meta' => $payload['meta'] ?? null,
            ]);

            $this->recordCashMovement($expense, $actor, 'decaissement', 'Depense #'.$expense->number);

            return $expense->fresh();
        });
    }

    public function cancel(Expense $expense, string $reason, User $actor): Expense
    {
        return DB::transaction(function () use ($expense, $reason, $actor): Expense {
            $expense = Expense::query()->lockForUpdate()->findOrFail($expense->id);
            if ($expense->cancelled_at) {
                throw new RuntimeException('Cette depense est deja annulee.');
            }

            $this->financialPeriodService->assertDateWritable(
                (int) $expense->tenant_id,
                now()->toDateString(),
                'expenses',
                $actor,
                [
                    'override_closed_period' => false,
                    'override_reason' => null,
                    'operation' => 'expense_cancel',
                    'resource_type' => Expense::class,
                    'resource_id' => $expense->id,
                ]
            );

            $expense->update([
                'status' => 'annule',
                'cancelled_at' => now(),
                'cancelled_by_user_id' => $actor->id,
                'cancellation_reason' => $reason,
            ]);

            $this->recordCashMovement($expense, $actor, 'encaissement', 'Annulation depense #'.$expense->number);

            return $expense->fresh();
        });
    }

    private function recordCashMovement(Expense $expense, User $actor, string $type, string $description): void
    {
        $amount = abs((float) $expense->amount);

        CashMovement::create([
            'tenant_id' => $expense->tenant_id,
            'cashbox_id' => $expense->cashbox_id,
            'bank_account_id' => $expense->bank_account_id,
            'movement_type' => $type,
            'source_type' => Expense::class,
            'source_id' => $expense->id,
            'amount' => $amount,
            'currency' => $expense->currency ?? 'XOF',
            'movement_date' => $expense->expense_date,
            'reference' => $expense->reference,
            'status' => 'valide',
            'description' => $description,
            'created_by_user_id' => $actor->id,
            'meta' => ['expense_number' => $expense->number],
        ]);

        $delta = $type === 'decaissement' ? -$amount : $amount;
        if ($expense->cashbox_id) {
            Cashbox::query()->whereKey($expense->cashbox_id)->update(['current_balance' => DB::raw('current_balance + ('.(float) $delta.')')]);
        }
        if ($expense->bank_account_id) {
            BankAccount::query()->whereKey($expense->bank_account_id)->update(['current_balance' => DB::raw('current_balance + ('.(float) $delta.')')]);
        }
    }

    private function generateNumber(int $tenantId): string
    {
        $count = Expense::query()->where('tenant_id', $tenantId)->count() + 1;
        return sprintf('DEP-%d-T%d-%06d', now()->year, $tenantId, $count);
    }
}
