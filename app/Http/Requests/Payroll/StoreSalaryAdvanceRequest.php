<?php

namespace App\Http\Requests\Payroll;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSalaryAdvanceRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        $tenantId = (int) ($this->user()?->tenant_id ?? 0);
        return [
            'enseignant_id' => ['required', Rule::exists('enseignants','id')->where(fn($q)=>$q->where('tenant_id',$tenantId))],
            'cashbox_id' => ['nullable', Rule::exists('cashboxes','id')->where(fn($q)=>$q->where('tenant_id',$tenantId))],
            'bank_account_id' => ['nullable', Rule::exists('bank_accounts','id')->where(fn($q)=>$q->where('tenant_id',$tenantId))],
            'advance_date' => ['required','date'],
            'amount' => ['required','numeric','min:0.01'],
            'reference' => ['nullable','string','max:120'],
            'description' => ['nullable','string'],
            'override_closed_period' => ['nullable','boolean'],
            'override_reason'        => ['nullable','string','max:500'],
        ];
    }
}

