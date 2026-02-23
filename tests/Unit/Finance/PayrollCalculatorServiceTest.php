<?php

namespace Tests\Unit\Finance;

use App\Models\Payroll;
use App\Models\PayrollAdvanceSettlement;
use App\Models\SalaryAdvance;
use App\Services\Finance\PayrollCalculatorService;
use Illuminate\Support\Collection;
use Tests\TestCase;

class PayrollCalculatorServiceTest extends TestCase
{
    public function test_it_computes_and_validates_payroll_totals_consistently(): void
    {
        $payroll = new Payroll([
            'base_salary' => 100000,
            'overtime_hours' => 5,
            'overtime_amount' => 10000,
            'bonuses_amount' => 5000,
            'deductions_amount' => 3000,
            'advances_deducted_amount' => 12000,
            'gross_amount' => 115000,
            'net_amount' => 100000,
            'paid_amount' => 0,
            'remaining_amount' => 100000,
            'meta' => [
                'bonus_lines' => [
                    ['label' => 'Prime transport', 'montant' => 5000],
                ],
                'deduction_lines' => [
                    ['label' => 'Cotisation sociale', 'montant' => 3000, 'type' => 'deduction'],
                ],
            ],
        ]);

        $advance = new SalaryAdvance(['number' => 'ADV-001']);
        $settlement = new PayrollAdvanceSettlement(['amount' => 12000]);
        $settlement->setRelation('advance', $advance);
        $payroll->setRelation('advanceSettlements', new Collection([$settlement]));

        $service = new PayrollCalculatorService();
        $lines = $service->computeLines($payroll);

        $this->assertCount(3, $lines['earnings']); // base + heures sup + prime transport
        $this->assertCount(2, $lines['deductions']); // cotisation + avance

        $gross = $service->computeGross($payroll, $lines);
        $deductions = $service->computeDeductions($payroll, $lines);
        $net = $service->computeNet($payroll, $gross, $deductions);

        $this->assertSame(115000.0, $gross);
        $this->assertSame(15000.0, $deductions);
        $this->assertSame(100000.0, $net);

        $service->validateTotals($payroll, $lines);
        $this->assertNotNull($service->numberInWords($net));
    }

    public function test_it_does_not_double_count_salary_advance_when_present_in_meta_and_settlements(): void
    {
        $payroll = new Payroll([
            'base_salary' => 160116,
            'overtime_hours' => 0,
            'overtime_amount' => 0,
            'bonuses_amount' => 0,
            'deductions_amount' => 0,
            'advances_deducted_amount' => 4500,
            'gross_amount' => 160116,
            'net_amount' => 155616,
            'paid_amount' => 0,
            'remaining_amount' => 155616,
            'meta' => [
                'deduction_lines' => [
                    ['label' => 'Avance salaire #ADV-002', 'montant' => 4500, 'type' => 'deduction'],
                ],
            ],
        ]);

        $advance = new SalaryAdvance(['number' => 'ADV-002']);
        $settlement = new PayrollAdvanceSettlement(['amount' => 4500]);
        $settlement->setRelation('advance', $advance);
        $payroll->setRelation('advanceSettlements', new Collection([$settlement]));

        $service = new PayrollCalculatorService();
        $lines = $service->computeLines($payroll);

        $this->assertCount(1, $lines['earnings']);
        $this->assertCount(1, $lines['deductions']);
        $this->assertSame(4500.0, $service->computeDeductions($payroll, $lines));
        $this->assertSame(155616.0, $service->computeNet($payroll, 160116.0, 4500.0));

        $service->validateTotals($payroll, $lines);
    }
}
