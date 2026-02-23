<?php

namespace App\Http\Requests\Expense;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        $tenantId = (int) ($this->user()?->tenant_id ?? 0);
        return [
            'expense_category_id' => ['nullable', Rule::exists('expense_categories', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'cashbox_id' => ['nullable', Rule::exists('cashboxes', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'bank_account_id' => ['nullable', Rule::exists('bank_accounts', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'expense_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['nullable', 'string', 'max:10'],
            'vendor_name' => ['nullable', 'string', 'max:150'],
            'payment_mode' => ['nullable', 'string', 'max:30'],
            'reference' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'override_closed_period' => ['nullable', 'boolean'],
            'override_reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
