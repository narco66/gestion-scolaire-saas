<?php

namespace App\Services\Finance;

use App\Models\BankAccount;
use App\Models\CashMovement;
use App\Models\Cashbox;
use App\Models\Paiement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CashMovementService
{
    public function attachDefaultCashRepository(Paiement $payment): Paiement
    {
        if ($payment->cashbox_id || $payment->bank_account_id) {
            return $payment;
        }

        if ($payment->mode === 'especes') {
            $cashboxId = Cashbox::query()
                ->where('tenant_id', $payment->tenant_id)
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->value('id');
            if ($cashboxId) {
                $payment->cashbox_id = $cashboxId;
                $payment->save();
            }
        } else {
            $bankId = BankAccount::query()
                ->where('tenant_id', $payment->tenant_id)
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->value('id');
            if ($bankId) {
                $payment->bank_account_id = $bankId;
                $payment->save();
            }
        }

        return $payment->fresh();
    }

    public function recordPaymentCollection(Paiement $payment, ?User $actor = null): ?CashMovement
    {
        $payment = $this->attachDefaultCashRepository($payment);

        if (! $payment->cashbox_id && ! $payment->bank_account_id) {
            return null;
        }

        if (CashMovement::query()
            ->where('source_type', Paiement::class)
            ->where('source_id', $payment->id)
            ->where('movement_type', 'encaissement')
            ->exists()) {
            return CashMovement::query()
                ->where('source_type', Paiement::class)
                ->where('source_id', $payment->id)
                ->where('movement_type', 'encaissement')
                ->first();
        }

        $movement = CashMovement::create([
            'tenant_id' => $payment->tenant_id,
            'cashbox_id' => $payment->cashbox_id,
            'bank_account_id' => $payment->bank_account_id,
            'movement_type' => 'encaissement',
            'source_type' => Paiement::class,
            'source_id' => $payment->id,
            'amount' => abs((float) $payment->montant),
            'currency' => 'XOF',
            'movement_date' => $payment->date_paiement ?? now()->toDateString(),
            'reference' => $payment->transaction_reference,
            'status' => 'valide',
            'description' => 'Encaissement paiement #'.$payment->id,
            'eleve_id' => $payment->facture?->eleve_id,
            'facture_id' => $payment->facture_id,
            'paiement_id' => $payment->id,
            'created_by_user_id' => $actor?->id ?? $payment->received_by_user_id,
            'meta' => ['mode' => $payment->mode],
        ]);

        $this->applyBalanceDelta($movement, +abs((float) $payment->montant));

        return $movement;
    }

    public function recordPaymentReversal(Paiement $originalPayment, Paiement $reversalPayment, ?User $actor = null): ?CashMovement
    {
        $originalPayment = $this->attachDefaultCashRepository($originalPayment);

        if (! $originalPayment->cashbox_id && ! $originalPayment->bank_account_id) {
            return null;
        }

        $reversalPayment->cashbox_id = $originalPayment->cashbox_id;
        $reversalPayment->bank_account_id = $originalPayment->bank_account_id;
        $reversalPayment->save();

        $movement = CashMovement::create([
            'tenant_id' => $originalPayment->tenant_id,
            'cashbox_id' => $originalPayment->cashbox_id,
            'bank_account_id' => $originalPayment->bank_account_id,
            'movement_type' => 'decaissement',
            'source_type' => Paiement::class,
            'source_id' => $reversalPayment->id,
            'amount' => abs((float) $reversalPayment->montant),
            'currency' => 'XOF',
            'movement_date' => $reversalPayment->date_paiement ?? now()->toDateString(),
            'reference' => $reversalPayment->transaction_reference,
            'status' => 'valide',
            'description' => 'Annulation paiement #'.$originalPayment->id,
            'eleve_id' => $originalPayment->facture?->eleve_id,
            'facture_id' => $originalPayment->facture_id,
            'paiement_id' => $reversalPayment->id,
            'created_by_user_id' => $actor?->id ?? $reversalPayment->received_by_user_id,
            'meta' => ['reversal_of_payment_id' => $originalPayment->id],
        ]);

        $this->applyBalanceDelta($movement, -abs((float) $reversalPayment->montant));

        return $movement;
    }

    private function applyBalanceDelta(CashMovement $movement, float $delta): void
    {
        if ($movement->cashbox_id) {
            Cashbox::query()->whereKey($movement->cashbox_id)->update([
                'current_balance' => DB::raw('current_balance + ('.(float) $delta.')'),
            ]);
        }

        if ($movement->bank_account_id) {
            BankAccount::query()->whereKey($movement->bank_account_id)->update([
                'current_balance' => DB::raw('current_balance + ('.(float) $delta.')'),
            ]);
        }
    }
}

