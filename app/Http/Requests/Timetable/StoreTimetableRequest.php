<?php

namespace App\Http\Requests\Timetable;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTimetableRequest extends FormRequest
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
            'school_year_id' => ['nullable', 'integer', Rule::exists('school_years', 'id')->where('tenant_id', $tenantId)],
            'academic_period_id' => ['nullable', 'integer', Rule::exists('academic_periods', 'id')->where('tenant_id', $tenantId)],
            'week_pattern' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', 'in:draft,published,archived'],
            'use_time_slots' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
