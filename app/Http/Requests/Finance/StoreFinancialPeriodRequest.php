<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFinancialPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tenantId = (int) ($this->user()?->tenant_id ?? 0);

        return [
            'name' => ['required', 'string', 'max:120'],
            'scope' => ['required', Rule::in(['all', 'payments', 'expenses', 'payroll'])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', Rule::in(['open', 'closed'])],
            'allow_admin_override' => ['nullable', 'boolean'],
            'school_year_id' => ['nullable', Rule::exists('school_years', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'academic_period_id' => ['nullable', Rule::exists('academic_periods', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'notes' => ['nullable', 'string', 'max:5000'],
            'closure_reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

