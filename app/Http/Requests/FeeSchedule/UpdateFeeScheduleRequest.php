<?php

namespace App\Http\Requests\FeeSchedule;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFeeScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tenantId = $this->user()?->tenant_id;

        return [
            'fee_category_id' => [
                'required',
                Rule::exists('fee_categories', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'school_year_id' => [
                'nullable',
                Rule::exists('school_years', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'academic_period_id' => [
                'nullable',
                Rule::exists('academic_periods', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'classe_id' => [
                'nullable',
                Rule::exists('classes', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'billing_frequency' => ['required', Rule::in(['one_shot', 'monthly', 'trimester', 'annual'])],
            'amount' => ['required', 'numeric', 'min:0'],
            'version' => ['nullable', 'integer', 'min:1'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_active' => ['nullable', 'boolean'],
            'meta' => ['nullable', 'array'],
        ];
    }
}

