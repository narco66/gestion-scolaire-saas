<?php

namespace App\Http\Requests\Facture;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateClassInvoicesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tenantId = (int) ($this->user()?->tenant_id ?? 0);

        return [
            'classe_id' => ['required', Rule::exists('classes', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'school_year_id' => ['required', Rule::exists('school_years', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'academic_period_id' => ['nullable', Rule::exists('academic_periods', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'date_emission' => ['required', 'date'],
            'echeance' => ['nullable', 'date', 'after_or_equal:date_emission'],
            'description_prefix' => ['nullable', 'string', 'max:255'],
            'only_active_schedules' => ['nullable', 'boolean'],
        ];
    }
}

