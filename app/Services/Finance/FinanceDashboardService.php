<?php

namespace App\Services\Finance;

use App\Models\Classe;
use App\Models\Eleve;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FinanceDashboardService
{
    public function classSummaries(int $tenantId): Collection
    {
        $classes = Classe::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('nom')
            ->get();

        if ($classes->isEmpty()) {
            return collect();
        }

        $studentMetrics = $this->studentMetricsByTenant($tenantId);

        return $classes->map(function (Classe $classe) use ($studentMetrics) {
            $students = $studentMetrics->where('classe_id', $classe->id)->values();

            $expected = (float) $students->sum('expected_amount');
            $paid = (float) $students->sum('paid_allocated_amount');
            $credit = (float) $students->sum('credit_balance');
            $remaining = max(0, $expected - $paid);

            $statusCounts = [
                'en_regle' => 0,
                'partiel' => 0,
                'impaye' => 0,
                'en_credit' => 0,
            ];

            foreach ($students as $student) {
                $statusCounts[$student['status']] = ($statusCounts[$student['status']] ?? 0) + 1;
            }

            return [
                'classe' => $classe,
                'eleves_count' => $students->count(),
                'expected_amount' => $expected,
                'paid_allocated_amount' => $paid,
                'remaining_amount' => $remaining,
                'credit_amount' => $credit,
                'recovery_rate' => $expected > 0 ? round(($paid / $expected) * 100, 2) : 0.0,
                'status_counts' => $statusCounts,
            ];
        });
    }

    public function classDetail(Classe $classe): array
    {
        $studentMetrics = $this->studentMetricsByTenant((int) $classe->tenant_id)
            ->where('classe_id', $classe->id)
            ->values();

        return [
            'classe' => $classe,
            'students' => $studentMetrics,
            'totals' => [
                'expected_amount' => (float) $studentMetrics->sum('expected_amount'),
                'paid_allocated_amount' => (float) $studentMetrics->sum('paid_allocated_amount'),
                'remaining_amount' => (float) $studentMetrics->sum('remaining_amount'),
                'credit_amount' => (float) $studentMetrics->sum('credit_balance'),
                'students_count' => $studentMetrics->count(),
            ],
        ];
    }

    public function studentDetail(Eleve $eleve): array
    {
        $expected = (float) DB::table('factures')
            ->where('tenant_id', $eleve->tenant_id)
            ->where('eleve_id', $eleve->id)
            ->selectRaw('COALESCE(SUM(montant - COALESCE(remise, 0)), 0) as total')
            ->value('total');

        $allocated = (float) DB::table('payment_allocations')
            ->where('tenant_id', $eleve->tenant_id)
            ->where('eleve_id', $eleve->id)
            ->selectRaw('COALESCE(SUM(amount), 0) as total')
            ->value('total');

        $paidGross = (float) DB::table('paiements')
            ->join('factures', 'factures.id', '=', 'paiements.facture_id')
            ->where('paiements.tenant_id', $eleve->tenant_id)
            ->where('factures.eleve_id', $eleve->id)
            ->whereNull('paiements.cancelled_at')
            ->where('paiements.statut', '!=', 'rejete')
            ->selectRaw('COALESCE(SUM(paiements.montant), 0) as total')
            ->value('total');

        $creditBalance = (float) DB::table('student_credits')
            ->where('tenant_id', $eleve->tenant_id)
            ->where('eleve_id', $eleve->id)
            ->selectRaw("COALESCE(SUM(CASE WHEN direction='credit' THEN amount ELSE -amount END), 0) as total")
            ->value('total');

        $debtsByCategory = collect(DB::table('factures')
            ->leftJoin('invoice_items', 'invoice_items.facture_id', '=', 'factures.id')
            ->leftJoin('fee_categories', 'fee_categories.id', '=', 'invoice_items.fee_category_id')
            ->leftJoinSub(
                DB::table('payment_allocations')
                    ->selectRaw('invoice_item_id, SUM(amount) as allocated_amount')
                    ->groupBy('invoice_item_id'),
                'allocs',
                'allocs.invoice_item_id',
                '=',
                'invoice_items.id'
            )
            ->where('factures.tenant_id', $eleve->tenant_id)
            ->where('factures.eleve_id', $eleve->id)
            ->selectRaw("
                COALESCE(fee_categories.kind, 'non_categorise') as kind,
                COALESCE(fee_categories.name, 'Non categorise') as category_name,
                SUM(CASE
                    WHEN invoice_items.id IS NOT NULL THEN (invoice_items.amount - COALESCE(invoice_items.discount_amount,0))
                    ELSE (factures.montant - COALESCE(factures.remise,0))
                END) as expected_amount,
                SUM(CASE
                    WHEN invoice_items.id IS NOT NULL THEN COALESCE(allocs.allocated_amount,0)
                    ELSE 0
                END) as paid_allocated_amount
            ")
            ->groupBy('kind', 'category_name')
            ->orderBy('kind')
            ->orderBy('category_name')
            ->get())->map(function ($row) {
                $expected = (float) $row->expected_amount;
                $paid = (float) $row->paid_allocated_amount;

                return [
                    'kind' => $row->kind,
                    'category_name' => $row->category_name,
                    'expected_amount' => $expected,
                    'paid_allocated_amount' => $paid,
                    'remaining_amount' => max(0, $expected - $paid),
                ];
            });

        $payments = \App\Models\Paiement::query()
            ->where('tenant_id', $eleve->tenant_id)
            ->whereHas('facture', fn ($q) => $q->where('eleve_id', $eleve->id))
            ->with(['facture', 'receipt', 'allocations.invoiceItem.feeCategory'])
            ->orderByDesc('date_paiement')
            ->orderByDesc('id')
            ->get();

        return [
            'eleve' => $eleve->loadMissing('classe', 'famille'),
            'summary' => [
                'expected_amount' => $expected,
                'paid_allocated_amount' => $allocated,
                'paid_gross_amount' => $paidGross,
                'remaining_amount' => max(0, $expected - $allocated),
                'credit_balance' => $creditBalance,
            ],
            'debts_by_category' => $debtsByCategory,
            'payments' => $payments,
        ];
    }

    private function studentMetricsByTenant(int $tenantId): Collection
    {
        $students = Eleve::query()
            ->where('tenant_id', $tenantId)
            ->with('classe')
            ->orderBy('nom')
            ->orderBy('prenom')
            ->get();

        if ($students->isEmpty()) {
            return collect();
        }

        $expectedByStudent = DB::table('factures')
            ->where('tenant_id', $tenantId)
            ->selectRaw('eleve_id, COALESCE(SUM(montant - COALESCE(remise,0)), 0) as total')
            ->groupBy('eleve_id')
            ->pluck('total', 'eleve_id');

        $paidByStudent = DB::table('payment_allocations')
            ->where('tenant_id', $tenantId)
            ->selectRaw('eleve_id, COALESCE(SUM(amount), 0) as total')
            ->groupBy('eleve_id')
            ->pluck('total', 'eleve_id');

        $creditByStudent = DB::table('student_credits')
            ->where('tenant_id', $tenantId)
            ->selectRaw("eleve_id, COALESCE(SUM(CASE WHEN direction='credit' THEN amount ELSE -amount END), 0) as total")
            ->groupBy('eleve_id')
            ->pluck('total', 'eleve_id');

        return $students->map(function (Eleve $eleve) use ($expectedByStudent, $paidByStudent, $creditByStudent) {
            $expected = (float) ($expectedByStudent[$eleve->id] ?? 0);
            $paid = (float) ($paidByStudent[$eleve->id] ?? 0);
            $credit = (float) ($creditByStudent[$eleve->id] ?? 0);
            $remaining = max(0, $expected - $paid);

            $status = 'impaye';
            if ($credit > 0) {
                $status = 'en_credit';
            } elseif ($expected <= 0) {
                $status = 'en_regle';
            } elseif ($paid >= $expected) {
                $status = 'en_regle';
            } elseif ($paid > 0) {
                $status = 'partiel';
            }

            return [
                'eleve' => $eleve,
                'classe_id' => $eleve->classe_id,
                'expected_amount' => $expected,
                'paid_allocated_amount' => $paid,
                'remaining_amount' => $remaining,
                'credit_balance' => $credit,
                'status' => $status,
            ];
        });
    }
}

