<?php

namespace App\Services\Finance;

use App\Models\CashMovement;
use App\Models\Enseignant;
use App\Models\Payroll;
use App\Models\PayrollAdvanceSettlement;
use App\Models\SalaryAdvance;
use App\Models\SalaryPayment;
use App\Models\TeacherPayrollProfile;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PayrollService
{
    public function __construct(private readonly FinancialPeriodService $financialPeriodService) {}

    public function generateMonthlyPayroll(Enseignant $enseignant, array $payload, User $actor): Payroll
    {
        // Vérification verrouillage de période (scope payroll) avant toute écriture
        $this->financialPeriodService->assertDateWritable(
            (int) $enseignant->tenant_id,
            Carbon::create((int) $payload['period_year'], (int) $payload['period_month'], 1)->toDateString(),
            'payroll',
            $actor,
            [
                'override_closed_period' => $payload['override_closed_period'] ?? false,
                'override_reason'        => $payload['override_reason'] ?? null,
                'operation'              => 'payroll_generate',
            ]
        );

        return DB::transaction(function () use ($enseignant, $payload, $actor): Payroll {
            $teacher = Enseignant::query()->whereKey($enseignant->id)->lockForUpdate()->firstOrFail();
            $tenantId = (int) $teacher->tenant_id;
            $year = (int) $payload['period_year'];
            $month = (int) $payload['period_month'];

            $existing = Payroll::query()
                ->where('tenant_id', $tenantId)
                ->where('enseignant_id', $teacher->id)
                ->where('period_year', $year)
                ->where('period_month', $month)
                ->first();
            if ($existing) {
                throw new RuntimeException('Un bulletin de paie existe deja pour cette periode.');
            }

            $profile = TeacherPayrollProfile::query()->firstOrCreate(
                ['tenant_id' => $tenantId, 'enseignant_id' => $teacher->id],
                ['base_salary' => 0, 'hourly_overtime_rate' => 0, 'is_active' => true]
            );

            $baseSalary = (float) ($payload['base_salary'] ?? $profile->base_salary);
            $overtimeHours = (float) ($payload['overtime_hours'] ?? $teacher->heures_sup ?? 0);
            $hourRate = (float) ($payload['hourly_overtime_rate'] ?? $profile->hourly_overtime_rate);
            $overtimeAmount = (float) ($payload['overtime_amount'] ?? ($overtimeHours * $hourRate));
            $bonuses = (float) ($payload['bonuses_amount'] ?? 0);
            $deductions = (float) ($payload['deductions_amount'] ?? 0);
            $gross = $baseSalary + $overtimeAmount + $bonuses;

            $openAdvances = SalaryAdvance::query()
                ->where('tenant_id', $tenantId)
                ->where('enseignant_id', $teacher->id)
                ->where('status', 'open')
                ->where('remaining_amount', '>', 0)
                ->orderBy('advance_date')
                ->lockForUpdate()
                ->get();

            $maxAdvanceDeduction = max(0, $gross - $deductions);
            $requestedAdvanceDeduction = $payload['advances_deducted_amount'] ?? null;
            $advancesDeducted = min(
                $maxAdvanceDeduction,
                $requestedAdvanceDeduction !== null ? (float) $requestedAdvanceDeduction : (float) $openAdvances->sum('remaining_amount')
            );

            $net = max(0, $gross - $deductions - $advancesDeducted);

            $payroll = Payroll::create([
                'tenant_id' => $tenantId,
                'enseignant_id' => $teacher->id,
                'school_year_id' => $payload['school_year_id'] ?? null,
                'period_year' => $year,
                'period_month' => $month,
                'number' => $this->nextNumber('PAY', Payroll::class, $tenantId),
                'base_salary' => $baseSalary,
                'overtime_hours' => $overtimeHours,
                'overtime_amount' => $overtimeAmount,
                'bonuses_amount' => $bonuses,
                'deductions_amount' => $deductions,
                'advances_deducted_amount' => $advancesDeducted,
                'gross_amount' => $gross,
                'net_amount' => $net,
                'paid_amount' => 0,
                'remaining_amount' => $net,
                'status' => 'validated',
                'validated_by_user_id' => $actor->id,
                'validated_at' => now(),
                'notes' => $payload['notes'] ?? null,
                'created_by_user_id' => $actor->id,
            ]);

            $toAllocate = $advancesDeducted;
            foreach ($openAdvances as $advance) {
                if ($toAllocate <= 0) {
                    break;
                }
                $amount = min($toAllocate, (float) $advance->remaining_amount);
                if ($amount <= 0) {
                    continue;
                }
                PayrollAdvanceSettlement::create([
                    'tenant_id' => $tenantId,
                    'payroll_id' => $payroll->id,
                    'salary_advance_id' => $advance->id,
                    'amount' => $amount,
                ]);
                $advance->remaining_amount = max(0, (float) $advance->remaining_amount - $amount);
                $advance->status = (float) $advance->remaining_amount <= 0 ? 'settled' : 'open';
                $advance->save();
                $toAllocate -= $amount;
            }

            return $payroll->fresh(['enseignant', 'advanceSettlements.advance']);
        });
    }

    public function createAdvance(Enseignant $enseignant, array $payload, User $actor): SalaryAdvance
    {
        // Vérification verrouillage de période (scope payroll) avant toute écriture
        $this->financialPeriodService->assertDateWritable(
            (int) $enseignant->tenant_id,
            $payload['advance_date'],
            'payroll',
            $actor,
            [
                'override_closed_period' => $payload['override_closed_period'] ?? false,
                'override_reason'        => $payload['override_reason'] ?? null,
                'operation'              => 'advance_create',
            ]
        );

        return DB::transaction(function () use ($enseignant, $payload, $actor): SalaryAdvance {
            $teacher = Enseignant::query()->whereKey($enseignant->id)->lockForUpdate()->firstOrFail();
            $tenantId = (int) $teacher->tenant_id;

            if (empty($payload['cashbox_id']) && empty($payload['bank_account_id'])) {
                throw new RuntimeException('Selectionnez une caisse ou un compte pour l\'avance.');
            }

            $advance = SalaryAdvance::create([
                'tenant_id' => $tenantId,
                'enseignant_id' => $teacher->id,
                'cashbox_id' => $payload['cashbox_id'] ?? null,
                'bank_account_id' => $payload['bank_account_id'] ?? null,
                'number' => $this->nextNumber('ADV', SalaryAdvance::class, $tenantId),
                'advance_date' => $payload['advance_date'],
                'amount' => $payload['amount'],
                'remaining_amount' => $payload['amount'],
                'status' => 'open',
                'reference' => $payload['reference'] ?? null,
                'description' => $payload['description'] ?? null,
                'created_by_user_id' => $actor->id,
            ]);

            $this->recordSalaryCashMovement($advance->tenant_id, $advance->cashbox_id, $advance->bank_account_id, 'decaissement', $advance->amount, $advance->advance_date, SalaryAdvance::class, $advance->id, 'Avance salaire #'.$advance->number, $actor->id);

            return $advance;
        });
    }

    public function payPayroll(Payroll $payroll, array $payload, User $actor): SalaryPayment
    {
        // Vérification verrouillage de période (scope payroll) avant toute écriture
        $this->financialPeriodService->assertDateWritable(
            (int) $payroll->tenant_id,
            $payload['payment_date'],
            'payroll',
            $actor,
            [
                'override_closed_period' => $payload['override_closed_period'] ?? false,
                'override_reason'        => $payload['override_reason'] ?? null,
                'operation'              => 'salary_payment',
                'resource_type'          => Payroll::class,
                'resource_id'            => $payroll->id,
            ]
        );

        return DB::transaction(function () use ($payroll, $payload, $actor): SalaryPayment {
            $payroll = Payroll::query()->whereKey($payroll->id)->lockForUpdate()->firstOrFail();
            if ($payroll->cancelled_at) {
                throw new RuntimeException('Bulletin de paie annule.');
            }
            if ($payroll->remaining_amount <= 0) {
                throw new RuntimeException('Ce bulletin est deja totalement paye.');
            }
            if (empty($payload['cashbox_id']) && empty($payload['bank_account_id'])) {
                throw new RuntimeException('Selectionnez une caisse ou un compte pour le paiement de salaire.');
            }

            $amount = (float) $payload['amount'];
            if ($amount <= 0 || $amount > (float) $payroll->remaining_amount) {
                throw new RuntimeException('Montant de paiement invalide pour ce bulletin.');
            }

            $payment = SalaryPayment::create([
                'tenant_id' => $payroll->tenant_id,
                'payroll_id' => $payroll->id,
                'enseignant_id' => $payroll->enseignant_id,
                'cashbox_id' => $payload['cashbox_id'] ?? null,
                'bank_account_id' => $payload['bank_account_id'] ?? null,
                'number' => $this->nextNumber('SAL', SalaryPayment::class, $payroll->tenant_id),
                'payment_date' => $payload['payment_date'],
                'amount' => $amount,
                'mode' => $payload['mode'] ?? null,
                'reference' => $payload['reference'] ?? null,
                'status' => 'valide',
                'notes' => $payload['notes'] ?? null,
                'created_by_user_id' => $actor->id,
            ]);

            $payroll->paid_amount = (float) $payroll->paid_amount + $amount;
            $payroll->remaining_amount = max(0, (float) $payroll->net_amount - (float) $payroll->paid_amount);
            $payroll->pay_date = $payload['payment_date'];
            $payroll->status = $payroll->remaining_amount <= 0 ? 'paid' : 'partial';
            $payroll->save();

            $this->recordSalaryCashMovement($payroll->tenant_id, $payment->cashbox_id, $payment->bank_account_id, 'decaissement', $payment->amount, $payment->payment_date, SalaryPayment::class, $payment->id, 'Paiement salaire #'.$payment->number, $actor->id);

            return $payment->fresh();
        });
    }

    private function recordSalaryCashMovement(int $tenantId, ?int $cashboxId, ?int $bankAccountId, string $movementType, float $amount, $date, string $sourceType, int $sourceId, string $description, int $actorId): void
    {
        CashMovement::create([
            'tenant_id' => $tenantId,
            'cashbox_id' => $cashboxId,
            'bank_account_id' => $bankAccountId,
            'movement_type' => $movementType,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'amount' => abs($amount),
            'currency' => 'XOF',
            'movement_date' => $date,
            'status' => 'valide',
            'description' => $description,
            'created_by_user_id' => $actorId,
            'meta' => ['payroll' => true],
        ]);

        $delta = $movementType === 'decaissement' ? -abs($amount) : abs($amount);
        if ($cashboxId) {
            DB::table('cashboxes')->where('id', $cashboxId)->update(['current_balance' => DB::raw('current_balance + ('.(float) $delta.')')]);
        }
        if ($bankAccountId) {
            DB::table('bank_accounts')->where('id', $bankAccountId)->update(['current_balance' => DB::raw('current_balance + ('.(float) $delta.')')]);
        }
    }

    private function nextNumber(string $prefix, string $modelClass, int $tenantId): string
    {
        $count = $modelClass::query()->where('tenant_id', $tenantId)->count() + 1;
        return sprintf('%s-%d-T%d-%06d', $prefix, now()->year, $tenantId, $count);
    }
}
