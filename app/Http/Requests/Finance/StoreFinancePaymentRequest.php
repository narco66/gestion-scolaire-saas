<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFinancePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tenantId = (int) ($this->user()?->tenant_id ?? 0);

        return [
            'facture_id' => ['required', Rule::exists('factures', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'cashbox_id' => ['nullable', Rule::exists('cashboxes', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'bank_account_id' => ['nullable', Rule::exists('bank_accounts', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'montant' => ['required', 'numeric', 'min:0.01'],
            'date_paiement' => ['required', 'date'],
            'mode' => ['nullable', 'string', 'max:20'],
            'statut' => ['nullable', 'string', 'max:20'],
            'payer_name' => ['nullable', 'string', 'max:255'],
            'transaction_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string'],
            'override_closed_period' => ['nullable', 'boolean'],
            'override_reason' => ['nullable', 'string', 'max:1000'],
            'credit_assignment_mode' => ['nullable', Rule::in(['next_due', 'other_category', 'unassigned'])],
            'credit_note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
