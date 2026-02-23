<?php

namespace Database\Seeders;

use App\Models\BankAccount;
use App\Models\Cashbox;
use App\Models\Enseignant;
use App\Models\Payroll;
use App\Models\SchoolYear;
use App\Models\User;
use App\Services\Finance\PayrollService;
use Illuminate\Database\Seeder;

class PayrollSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(PayrollService::class);

        foreach (Enseignant::query()->get()->groupBy('tenant_id') as $tenantId => $enseignants) {
            $actor = User::query()->where('tenant_id', $tenantId)->first();
            if (! $actor) {
                continue;
            }

            $cashbox = Cashbox::query()->where('tenant_id', $tenantId)->where('is_default', true)->first()
                ?? Cashbox::query()->where('tenant_id', $tenantId)->first();
            $bank = BankAccount::query()->where('tenant_id', $tenantId)->where('is_default', true)->first()
                ?? BankAccount::query()->where('tenant_id', $tenantId)->first();
            $schoolYear = SchoolYear::query()->where('tenant_id', $tenantId)->where('is_active', true)->first()
                ?? SchoolYear::query()->where('tenant_id', $tenantId)->latest('id')->first();

            foreach ($enseignants->take(3) as $enseignant) {
                // Avance
                $service->createAdvance($enseignant, [
                    'cashbox_id' => $cashbox?->id,
                    'bank_account_id' => $cashbox ? null : $bank?->id,
                    'advance_date' => now()->subDays(rand(20, 40))->toDateString(),
                    'amount' => rand(10000, 40000),
                    'reference' => 'ADV-SEED-'.uniqid(),
                    'description' => 'Avance seedee',
                ], $actor);

                $year = (int) now()->year;
                $month = (int) now()->month;

                $existing = Payroll::query()
                    ->where('tenant_id', $tenantId)
                    ->where('enseignant_id', $enseignant->id)
                    ->where('period_year', $year)
                    ->where('period_month', $month)
                    ->first();

                $payroll = $existing ?? $service->generateMonthlyPayroll($enseignant, [
                    'school_year_id' => $schoolYear?->id,
                    'period_year' => $year,
                    'period_month' => $month,
                    'base_salary' => rand(120000, 300000),
                    'overtime_hours' => rand(0, 10),
                    'bonuses_amount' => rand(0, 25000),
                    'deductions_amount' => rand(0, 10000),
                    'notes' => 'Payroll seedee',
                ], $actor);

                if ((float) $payroll->remaining_amount > 0) {
                    $service->payPayroll($payroll, [
                        'cashbox_id' => $cashbox?->id,
                        'bank_account_id' => $cashbox ? null : $bank?->id,
                        'payment_date' => now()->toDateString(),
                        'amount' => (float) $payroll->remaining_amount,
                        'mode' => $cashbox ? 'especes' : 'virement',
                        'reference' => 'SAL-SEED-'.uniqid(),
                    ], $actor);
                }
            }
        }
    }
}
