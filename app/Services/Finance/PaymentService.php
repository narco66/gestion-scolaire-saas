<?php

namespace App\Services\Finance;

use App\Events\Finance\PaymentPosted;
use App\Services\Finance\CashMovementService;
use App\Models\Facture;
use App\Models\InvoiceItem;
use App\Models\Paiement;
use App\Models\PaymentAllocation;
use App\Models\Receipt;
use App\Models\StudentCredit;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PaymentService
{
    public function __construct(
        private readonly LedgerService $ledgerService,
        private readonly CashMovementService $cashMovementService,
        private readonly FinancialPeriodService $financialPeriodService,
    ) {}

    public function recordForInvoice(Facture $facture, array $payload, ?User $actor = null): Paiement
    {
        return DB::transaction(function () use ($facture, $payload, $actor): Paiement {
            $facture = Facture::query()
                ->with(['items', 'allocations', 'eleve'])
                ->lockForUpdate()
                ->findOrFail($facture->id);

            if ($actor) {
                $this->financialPeriodService->assertDateWritable(
                    (int) $facture->tenant_id,
                    $payload['date_paiement'] ?? now()->toDateString(),
                    'payments',
                    $actor,
                    [
                        'override_closed_period' => $payload['override_closed_period'] ?? false,
                        'override_reason' => $payload['override_reason'] ?? null,
                        'operation' => 'payment_create',
                        'resource_type' => Facture::class,
                        'resource_id' => $facture->id,
                    ]
                );
            }

            $this->ensureDefaultInvoiceItem($facture);
            $facture->load('items', 'allocations');

            $payment = Paiement::create([
                'tenant_id' => $facture->tenant_id,
                'facture_id' => $facture->id,
                'received_by_user_id' => $payload['received_by_user_id'] ?? $actor?->id,
                'cashbox_id' => $payload['cashbox_id'] ?? null,
                'bank_account_id' => $payload['bank_account_id'] ?? null,
                'montant' => $payload['montant'],
                'payer_name' => $payload['payer_name'] ?? null,
                'date_paiement' => $payload['date_paiement'] ?? Carbon::now()->toDateString(),
                'mode' => $payload['mode'] ?? 'especes',
                'transaction_reference' => $payload['transaction_reference'] ?? null,
                'statut' => $payload['statut'] ?? 'valide',
                'notes' => $payload['notes'] ?? null,
                'support_path' => $payload['support_path'] ?? null,
            ]);

            $amountToAllocate = (float) $payment->montant;
            $sequence = 1;

            foreach ($facture->items()->orderBy('sort_order')->orderBy('id')->lockForUpdate()->get() as $item) {
                $itemRemaining = max(0, (float) $item->amount - (float) $item->discount_amount - (float) $item->allocated_amount);
                if ($itemRemaining <= 0 || $amountToAllocate <= 0) {
                    continue;
                }

                $allocated = min($itemRemaining, $amountToAllocate);

                PaymentAllocation::create([
                    'tenant_id' => $facture->tenant_id,
                    'paiement_id' => $payment->id,
                    'facture_id' => $facture->id,
                    'invoice_item_id' => $item->id,
                    'eleve_id' => $facture->eleve_id,
                    'amount' => $allocated,
                    'allocation_type' => 'invoice_item',
                    'sequence' => $sequence++,
                ]);

                $item->increment('allocated_amount', $allocated);
                $amountToAllocate -= $allocated;
            }

            if ($amountToAllocate > 0) {
                $currentCredit = (float) StudentCredit::query()
                    ->where('eleve_id', $facture->eleve_id)
                    ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'credit' THEN amount ELSE -amount END),0) as balance")
                    ->value('balance');

                StudentCredit::create([
                    'tenant_id' => $facture->tenant_id,
                    'eleve_id' => $facture->eleve_id,
                    'paiement_id' => $payment->id,
                    'direction' => 'credit',
                    'amount' => $amountToAllocate,
                    'balance_after' => $currentCredit + $amountToAllocate,
                    'status' => 'active',
                    'assignment_mode' => $payload['credit_assignment_mode'] ?? 'unassigned',
                    'note' => $payload['credit_note'] ?? 'Surplus de paiement',
                    'meta' => [
                        'source' => 'payment_overage',
                        'facture_id' => $facture->id,
                    ],
                ]);
            }

            $this->refreshFactureStatus($facture->fresh(['allocations', 'items']));

            $this->cashMovementService->recordPaymentCollection($payment->fresh('facture'), $actor);
            event(new PaymentPosted($payment->fresh()));

            return $payment->fresh(['facture.eleve', 'allocations', 'creditEntries']);
        });
    }

    private function ensureDefaultInvoiceItem(Facture $facture): void
    {
        if ($facture->items()->exists()) {
            return;
        }

        InvoiceItem::create([
            'tenant_id' => $facture->tenant_id,
            'facture_id' => $facture->id,
            'label' => $facture->description ?: ('Facture '.$facture->numero),
            'quantity' => 1,
            'unit_price' => (float) $facture->montant,
            'amount' => (float) $facture->montant,
            'discount_amount' => (float) ($facture->remise ?? 0),
            'allocated_amount' => 0,
            'school_year_id' => $facture->school_year_id,
            'academic_period_id' => $facture->academic_period_id,
            'sort_order' => 1,
            'meta' => ['auto_generated' => true],
        ]);
    }

    private function refreshFactureStatus(Facture $facture): void
    {
        $expected = $facture->expected_amount;
        $allocated = $facture->allocated_amount;

        $status = 'impayee';
        if ($allocated > 0 && $allocated < $expected) {
            $status = 'partielle';
        } elseif ($expected > 0 && $allocated >= $expected) {
            $status = 'payee';
        }

        $facture->update(['statut' => $status]);
    }

    public function cancelPayment(Paiement $payment, string $reason, User $actor): Paiement
    {
        return DB::transaction(function () use ($payment, $reason, $actor): Paiement {
            /** @var Paiement $original */
            $original = Paiement::query()
                ->with([
                    'facture.items',
                    'allocations',
                    'creditEntries',
                    'receipt',
                    'reversals',
                ])
                ->lockForUpdate()
                ->findOrFail($payment->id);

            $this->financialPeriodService->assertDateWritable(
                (int) $original->tenant_id,
                now()->toDateString(),
                'payments',
                $actor,
                [
                    'override_closed_period' => false,
                    'override_reason' => null,
                    'operation' => 'payment_cancel',
                    'resource_type' => Paiement::class,
                    'resource_id' => $original->id,
                ]
            );

            if ((int) $original->tenant_id !== (int) $actor->tenant_id) {
                throw new RuntimeException('Tentative d\'annulation hors tenant.');
            }

            if ($original->cancelled_at !== null || $original->reversals()->exists()) {
                throw new RuntimeException('Ce paiement est deja annule.');
            }

            $reversal = Paiement::create([
                'tenant_id' => $original->tenant_id,
                'facture_id' => $original->facture_id,
                'received_by_user_id' => $actor->id,
                'montant' => -1 * (float) $original->montant,
                'payer_name' => $original->payer_name,
                'date_paiement' => now()->toDateString(),
                'mode' => $original->mode,
                'transaction_reference' => 'REV-'.$original->id.'-'.now()->format('YmdHis'),
                'statut' => 'valide',
                'notes' => 'Annulation paiement #'.$original->id,
                'reversal_payment_id' => $original->id,
            ]);

            foreach ($original->allocations as $allocation) {
                PaymentAllocation::create([
                    'tenant_id' => $allocation->tenant_id,
                    'paiement_id' => $reversal->id,
                    'facture_id' => $allocation->facture_id,
                    'invoice_item_id' => $allocation->invoice_item_id,
                    'eleve_id' => $allocation->eleve_id,
                    'amount' => -1 * (float) $allocation->amount,
                    'allocation_type' => 'reversal',
                    'sequence' => $allocation->sequence,
                    'meta' => ['reversal_of_allocation_id' => $allocation->id],
                ]);

                if ($allocation->invoice_item_id) {
                    InvoiceItem::query()->whereKey($allocation->invoice_item_id)->decrement('allocated_amount', (float) $allocation->amount);
                }
            }

            $creditCredits = $original->creditEntries->where('direction', 'credit');
            foreach ($creditCredits as $creditEntry) {
                $currentBalance = (float) StudentCredit::query()
                    ->where('tenant_id', $original->tenant_id)
                    ->where('eleve_id', $creditEntry->eleve_id)
                    ->selectRaw("COALESCE(SUM(CASE WHEN direction='credit' THEN amount ELSE -amount END), 0) as balance")
                    ->value('balance');

                StudentCredit::create([
                    'tenant_id' => $creditEntry->tenant_id,
                    'eleve_id' => $creditEntry->eleve_id,
                    'paiement_id' => $reversal->id,
                    'payment_allocation_id' => null,
                    'receipt_id' => null,
                    'direction' => 'debit',
                    'amount' => (float) $creditEntry->amount,
                    'balance_after' => $currentBalance - (float) $creditEntry->amount,
                    'status' => 'active',
                    'fee_category_id' => $creditEntry->fee_category_id,
                    'assignment_mode' => 'reversal',
                    'note' => 'Annulation du credit issu du paiement #'.$original->id,
                    'meta' => ['reversal_of_credit_id' => $creditEntry->id],
                ]);
            }

            $original->forceFill([
                'cancelled_at' => now(),
                'cancelled_by_user_id' => $actor->id,
                'cancellation_reason' => $reason,
                'statut' => 'annule',
            ])->save();

            if ($original->receipt) {
                $original->receipt->forceFill([
                    'status' => 'ANNULE',
                    'cancelled_at' => now(),
                    'cancelled_by_user_id' => $actor->id,
                    'cancellation_reason' => $reason,
                ])->save();
            }

            $this->refreshFactureStatus($original->facture->fresh(['allocations', 'items']));
            $this->cashMovementService->recordPaymentReversal($original->fresh('facture'), $reversal->fresh('facture'), $actor);
            $this->ledgerService->recordPaymentReversal($original->fresh('receipt'), $reversal, $actor->id);

            return $original->fresh(['facture', 'receipt', 'reversals', 'allocations', 'creditEntries']);
        });
    }
}
