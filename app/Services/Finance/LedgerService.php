<?php

namespace App\Services\Finance;

use App\Models\LedgerEntry;
use App\Models\Paiement;

class LedgerService
{
    public function recordPayment(Paiement $payment): void
    {
        $payment->loadMissing(['facture.eleve', 'allocations', 'creditEntries', 'receipt']);

        if (LedgerEntry::query()
            ->where('entry_type', 'payment')
            ->where('paiement_id', $payment->id)
            ->exists()) {
            return;
        }

        $allocated = (float) $payment->allocations->sum('amount');
        $creditPart = (float) $payment->creditEntries->where('direction', 'credit')->sum('amount');
        $cashAccountCode = $payment->mode === 'especes' ? '531' : '512';
        $cashAccountLabel = $payment->mode === 'especes' ? 'Caisse' : 'Banque/Mobile';

        $common = [
            'tenant_id' => $payment->tenant_id,
            'entry_date' => $payment->date_paiement ?? now()->toDateString(),
            'entry_type' => 'payment',
            'reference_type' => Paiement::class,
            'reference_id' => $payment->id,
            'document_number' => $payment->receipt?->receipt_number,
            'description' => 'Paiement facture #'.$payment->facture_id,
            'eleve_id' => $payment->facture?->eleve_id,
            'facture_id' => $payment->facture_id,
            'paiement_id' => $payment->id,
            'receipt_id' => $payment->receipt?->id,
            'created_by' => $payment->received_by_user_id,
        ];

        LedgerEntry::create(array_merge($common, [
            'account_code' => $cashAccountCode,
            'account_label' => $cashAccountLabel,
            'debit' => $payment->montant,
            'credit' => 0,
            'meta' => ['mode' => $payment->mode],
        ]));

        if ($allocated > 0) {
            LedgerEntry::create(array_merge($common, [
                'account_code' => '411',
                'account_label' => 'Creances eleves',
                'debit' => 0,
                'credit' => $allocated,
                'meta' => ['component' => 'allocation'],
            ]));
        }

        if ($creditPart > 0) {
            LedgerEntry::create(array_merge($common, [
                'account_code' => '4191',
                'account_label' => 'Avances et credits eleves',
                'debit' => 0,
                'credit' => $creditPart,
                'meta' => ['component' => 'student_credit'],
            ]));
        }
    }

    public function recordPaymentReversal(Paiement $originalPayment, Paiement $reversalPayment, ?int $actorId = null): void
    {
        $entries = LedgerEntry::query()
            ->where('paiement_id', $originalPayment->id)
            ->orderBy('id')
            ->get();

        foreach ($entries as $entry) {
            LedgerEntry::create([
                'tenant_id' => $entry->tenant_id,
                'entry_date' => $reversalPayment->date_paiement ?? now()->toDateString(),
                'entry_type' => 'reversal',
                'account_code' => $entry->account_code,
                'account_label' => $entry->account_label,
                'debit' => $entry->credit,
                'credit' => $entry->debit,
                'reference_type' => Paiement::class,
                'reference_id' => $reversalPayment->id,
                'document_number' => $originalPayment->receipt?->receipt_number,
                'description' => 'Annulation paiement #'.$originalPayment->id,
                'eleve_id' => $entry->eleve_id,
                'facture_id' => $entry->facture_id,
                'paiement_id' => $reversalPayment->id,
                'receipt_id' => null,
                'created_by' => $actorId,
                'meta' => [
                    'reversal_of_ledger_entry_id' => $entry->id,
                    'original_payment_id' => $originalPayment->id,
                    'reversal_payment_id' => $reversalPayment->id,
                ],
            ]);
        }
    }
}
