<?php

namespace App\Services\Finance;

use App\Models\Paiement;
use App\Models\Receipt;
use App\Models\StudentCredit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReceiptService
{
    public function __construct(
        private readonly ReceiptNumberGenerator $numberGenerator,
    ) {
    }

    public function generateForPayment(Paiement $payment): Receipt
    {
        $payment->loadMissing([
            'facture.eleve.classe',
            'allocations.invoiceItem.feeCategory',
            'creditEntries',
            'receivedBy',
        ]);

        $existing = $payment->receipt;
        if ($existing) {
            return $existing;
        }

        $maxAttempts = 5;
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return $this->attemptGeneration($payment);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= $maxAttempts) {
                    throw $e;
                }
                // Another concurrent transaction just claimed this sequence number.
                // After the inner savepoint is rolled back the outer transaction is
                // still alive, so we can safely reload and retry.
                $payment->refresh();
                if ($payment->receipt) {
                    return $payment->receipt;
                }
            }
        }

        // Unreachable, but satisfies the return-type checker.
        throw new \RuntimeException('Receipt generation failed after max attempts.');
    }

    private function attemptGeneration(Paiement $payment): Receipt
    {
        return DB::transaction(function () use ($payment): Receipt {
            $payment = Paiement::query()
                ->with(['facture.eleve.classe', 'allocations.invoiceItem.feeCategory', 'creditEntries', 'receivedBy'])
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($payment->receipt) {
                return $payment->receipt;
            }

            $issuedAt = $payment->date_paiement ? $payment->date_paiement->copy()->setTime(now()->hour, now()->minute, now()->second) : now();
            $fiscalYear = (int) $issuedAt->format('Y');
            $number = $this->numberGenerator->next((int) $payment->tenant_id, $fiscalYear);

            $allocatedAmount = (float) $payment->allocations->sum('amount');
            $creditAmount = (float) $payment->creditEntries
                ->where('direction', 'credit')
                ->sum('amount');

            $remainingBalance = (float) optional($payment->facture)->remaining_amount;

            $snapshot = [
                'payment' => [
                    'id' => $payment->id,
                    'date' => optional($payment->date_paiement)->toDateString(),
                    'amount' => (float) $payment->montant,
                    'mode' => $payment->mode,
                    'reference' => $payment->transaction_reference,
                    'payer_name' => $payment->payer_name,
                    'status' => $payment->statut,
                ],
                'student' => $payment->eleve ? [
                    'id' => $payment->eleve->id,
                    'nom' => $payment->eleve->nom,
                    'prenom' => $payment->eleve->prenom,
                    'classe' => $payment->eleve->classe?->nom,
                ] : null,
                'allocations' => $payment->allocations->map(function ($allocation) {
                    return [
                        'id' => $allocation->id,
                        'amount' => (float) $allocation->amount,
                        'invoice_item_id' => $allocation->invoice_item_id,
                        'label' => $allocation->invoiceItem?->label,
                        'fee_category' => $allocation->invoiceItem?->feeCategory?->name,
                    ];
                })->values()->all(),
                'credit' => [
                    'amount' => $creditAmount,
                    'assignment_mode' => $payment->creditEntries->first()?->assignment_mode,
                ],
                'balance_after' => $remainingBalance,
            ];

            $verificationCode = strtoupper(Str::random(12));

            $receipt = Receipt::create([
                'tenant_id' => $payment->tenant_id,
                'paiement_id' => $payment->id,
                'eleve_id' => $payment->facture->eleve_id,
                'facture_id' => $payment->facture_id,
                'issued_by_user_id' => $payment->received_by_user_id,
                'receipt_number' => $number['receipt_number'],
                'fiscal_year' => $fiscalYear,
                'sequence' => $number['sequence'],
                'issued_at' => now(),
                'status' => 'VALIDE',
                'payer_name' => $payment->payer_name,
                'payment_mode' => $payment->mode,
                'payment_reference' => $payment->transaction_reference,
                'amount_paid' => $payment->montant,
                'allocated_amount' => $allocatedAmount,
                'credit_amount' => $creditAmount,
                'remaining_balance_after' => $remainingBalance,
                'verification_code' => $verificationCode,
                'snapshot' => $snapshot,
            ]);

            $receipt->hash = hash('sha256', json_encode([
                'receipt_number' => $receipt->receipt_number,
                'payment_id' => $receipt->paiement_id,
                'issued_at' => $receipt->issued_at?->toIso8601String(),
                'amount_paid' => (float) $receipt->amount_paid,
                'snapshot' => $snapshot,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $receipt->save();

            StudentCredit::query()
                ->where('paiement_id', $payment->id)
                ->whereNull('receipt_id')
                ->update(['receipt_id' => $receipt->id]);

            $payment->forceFill(['receipt_generated_at' => now()])->save();

            return $receipt->fresh();
        });
    }
}

