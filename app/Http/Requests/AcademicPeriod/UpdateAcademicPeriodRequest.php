<?php

namespace App\Http\Requests\AcademicPeriod;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAcademicPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $periodId = $this->route('academic_period')?->id;

        return [
            'school_year_id' => ['required', 'integer', 'exists:school_years,id'],
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('academic_periods', 'name')
                    ->ignore($periodId)
                    ->where(fn ($q) => $q->where('school_year_id', $this->input('school_year_id'))),
            ],
            'type' => ['required', 'string', 'in:trimester,semester,custom'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_closed' => ['nullable', 'boolean'],
        ];
    }
}
