<?php

namespace App\Services\Finance;

use App\Models\Payroll;
use Illuminate\Support\Collection;
use RuntimeException;

class PayrollCalculatorService
{
    public function computeLines(Payroll $payroll): array
    {
        $meta = is_array($payroll->meta) ? $payroll->meta : [];

        $earningLines = collect();
        $deductionLines = collect();

        $earningLines->push($this->line('Salaire de base', (float) $payroll->base_salary, 'gain'));

        if ((float) $payroll->overtime_amount > 0 || (float) $payroll->overtime_hours > 0) {
            $earningLines->push([
                'label' => 'Heures supplementaires',
                'base' => (float) $payroll->overtime_hours,
                'taux' => $meta['hourly_overtime_rate'] ?? null,
                'montant' => $this->roundAmount((float) $payroll->overtime_amount),
                'type' => 'gain',
            ]);
        }

        foreach ($this->normalizeMetaLines($meta['bonus_lines'] ?? null, 'Primes') as $line) {
            $earningLines->push($line);
        }
        if ((float) $payroll->bonuses_amount > 0 && $this->sumMontants($earningLines->slice(1)) < $this->roundAmount((float) $payroll->bonuses_amount)) {
            $earningLines->push($this->line('Primes diverses', (float) $payroll->bonuses_amount - $this->sumMontants($earningLines->slice(1)), 'gain'));
        }

        $advanceSettlements = $payroll->relationLoaded('advanceSettlements')
            ? $payroll->advanceSettlements
            : $payroll->advanceSettlements()->with('advance')->get();

        $hasAdvanceSettlements = $advanceSettlements->isNotEmpty();
        foreach ($this->normalizeMetaLines($meta['deduction_lines'] ?? null, 'Retenues') as $line) {
            if ($hasAdvanceSettlements && $this->isAdvanceDeductionLabel((string) ($line['label'] ?? ''))) {
                // Legacy records may duplicate advances in meta + settlements.
                continue;
            }
            $deductionLines->push($line);
        }
        if ((float) $payroll->deductions_amount > 0 && $this->sumMontants($deductionLines) < $this->roundAmount((float) $payroll->deductions_amount)) {
            $deductionLines->push($this->line('Retenues diverses', (float) $payroll->deductions_amount - $this->sumMontants($deductionLines), 'deduction'));
        }

        foreach ($advanceSettlements as $settlement) {
            $deductionLines->push([
                'label' => 'Avance salaire'.($settlement->advance?->number ? ' #'.$settlement->advance->number : ''),
                'base' => null,
                'taux' => null,
                'montant' => $this->roundAmount((float) $settlement->amount),
                'type' => 'deduction',
            ]);
        }

        if ((float) $payroll->advances_deducted_amount > 0 && $this->sumMontants($deductionLines->filter(fn ($l) => $this->isAdvanceDeductionLabel((string) ($l['label'] ?? '')))) < $this->roundAmount((float) $payroll->advances_deducted_amount)) {
            $deductionLines->push($this->line('Avances sur salaire', (float) $payroll->advances_deducted_amount, 'deduction'));
        }

        return [
            'earnings' => $earningLines->values()->all(),
            'deductions' => $deductionLines->values()->all(),
        ];
    }

    public function computeGross(Payroll $payroll, ?array $lines = null): float
    {
        $lines ??= $this->computeLines($payroll);
        return $this->roundAmount($this->sumMontants(collect($lines['earnings'] ?? [])));
    }

    public function computeDeductions(Payroll $payroll, ?array $lines = null): float
    {
        $lines ??= $this->computeLines($payroll);
        return $this->roundAmount($this->sumMontants(collect($lines['deductions'] ?? [])));
    }

    public function computeNet(Payroll $payroll, ?float $gross = null, ?float $deductions = null): float
    {
        $gross ??= $this->computeGross($payroll);
        $deductions ??= $this->computeDeductions($payroll);
        return $this->roundAmount(max(0, $gross - $deductions));
    }

    public function handleRounding(float $amount): float
    {
        return $this->roundAmount($amount);
    }

    public function validateTotals(Payroll $payroll, ?array $lines = null): void
    {
        $gross = $this->computeGross($payroll, $lines);
        $deductions = $this->computeDeductions($payroll, $lines);
        $net = $this->computeNet($payroll, $gross, $deductions);

        $storedGross = $this->roundAmount((float) $payroll->gross_amount);
        $storedNet = $this->roundAmount((float) $payroll->net_amount);
        $expectedNet = $this->roundAmount($storedGross - $this->roundAmount((float) $payroll->deductions_amount + (float) $payroll->advances_deducted_amount));

        if (abs($net - $storedNet) > 0.01) {
            throw new RuntimeException("Incoherence paie: net calcule ({$net}) != net stocke ({$storedNet}).");
        }

        if (abs($storedGross - $gross) > 0.01) {
            throw new RuntimeException("Incoherence paie: brut calcule ({$gross}) != brut stocke ({$storedGross}).");
        }

        if (abs($storedNet - $expectedNet) > 0.01) {
            throw new RuntimeException("Incoherence paie: brut - retenues != net stocke.");
        }
    }

    public function numberInWords(?float $amount, string $currency = 'CFA'): ?string
    {
        if ($amount === null) {
            return null;
        }
        $rounded = (int) round($amount);

        if (class_exists(\NumberFormatter::class)) {
            try {
                $fmt = new \NumberFormatter('fr', \NumberFormatter::SPELLOUT);
                return ucfirst((string) $fmt->format($rounded)).' '.$currency;
            } catch (\Throwable) {
                // fallback below
            }
        }

        return number_format($rounded, 0, ',', ' ').' '.$currency;
    }

    private function line(string $label, float $montant, string $type): array
    {
        return [
            'label' => $label,
            'base' => null,
            'taux' => null,
            'montant' => $this->roundAmount($montant),
            'type' => $type,
        ];
    }

    private function normalizeMetaLines($lines, string $defaultPrefix): array
    {
        if (! is_array($lines)) {
            return [];
        }

        return collect($lines)->map(function ($line, $idx) use ($defaultPrefix) {
            if (! is_array($line)) {
                return null;
            }

            return [
                'label' => (string) ($line['label'] ?? ($defaultPrefix.' '.((int) $idx + 1))),
                'base' => isset($line['base']) ? (float) $line['base'] : null,
                'taux' => isset($line['taux']) ? (float) $line['taux'] : null,
                'montant' => $this->roundAmount((float) ($line['montant'] ?? 0)),
                'type' => ($line['type'] ?? 'gain') === 'deduction' ? 'deduction' : 'gain',
            ];
        })->filter()->values()->all();
    }

    private function sumMontants(Collection $lines): float
    {
        return $this->roundAmount((float) $lines->sum(fn ($line) => (float) ($line['montant'] ?? 0)));
    }

    private function isAdvanceDeductionLabel(string $label): bool
    {
        $normalized = mb_strtolower(trim($label), 'UTF-8');

        return str_starts_with($normalized, 'avance salaire')
            || str_starts_with($normalized, 'avances sur salaire');
    }

    private function roundAmount(float $amount): float
    {
        return round($amount, 2);
    }
}
