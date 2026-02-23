<?php

namespace App\Http\Requests\Payroll;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSalaryPaymentRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        $tenantId = (int) ($this->user()?->tenant_id ?? 0);
        return [
            'cashbox_id' => ['nullable', Rule::exists('cashboxes','id')->where(fn($q)=>$q->where('tenant_id',$tenantId))],
            'bank_account_id' => ['nullable', Rule::exists('bank_accounts','id')->where(fn($q)=>$q->where('tenant_id',$tenantId))],
            'payment_date' => ['required','date'],
            'amount' => ['required','numeric','min:0.01'],
            'mode' => ['nullable','string','max:30'],
            'reference' => ['nullable','string','max:120'],
            'notes' => ['nullable','string'],
            'override_closed_period' => ['nullable','boolean'],
            'override_reason'        => ['nullable','string','max:500'],
        ];
    }
}

