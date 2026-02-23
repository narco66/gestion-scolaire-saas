<?php

namespace App\Http\Requests\Payroll;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GeneratePayrollRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        $tenantId = (int) ($this->user()?->tenant_id ?? 0);
        return [
            'enseignant_id' => ['required', Rule::exists('enseignants', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'school_year_id' => ['nullable', Rule::exists('school_years', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'period_year' => ['required','integer','min:2000','max:2100'],
            'period_month' => ['required','integer','min:1','max:12'],
            'base_salary' => ['nullable','numeric','min:0'],
            'overtime_hours' => ['nullable','numeric','min:0'],
            'hourly_overtime_rate' => ['nullable','numeric','min:0'],
            'overtime_amount' => ['nullable','numeric','min:0'],
            'bonuses_amount' => ['nullable','numeric','min:0'],
            'deductions_amount' => ['nullable','numeric','min:0'],
            'advances_deducted_amount' => ['nullable','numeric','min:0'],
            'notes' => ['nullable','string'],
            'override_closed_period' => ['nullable','boolean'],
            'override_reason'        => ['nullable','string','max:500'],
        ];
    }
}

