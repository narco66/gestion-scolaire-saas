<?php

namespace App\Http\Requests\Timetable;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TimetableCalendarFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'view' => $this->input('view', 'class'),
            'calendar_view' => $this->input('calendar_view'),
            'week' => $this->input('week'),
        ]);
    }

    public function rules(): array
    {
        $tenantId = (int) ($this->user()?->tenant_id ?? 0);

        return [
            'view' => ['nullable', Rule::in(['class', 'teacher', 'room', 'all'])],
            'calendar_view' => ['nullable', Rule::in(['timeGridWeek', 'timeGridDay', 'dayGridMonth'])],
            'week' => ['nullable', 'date'],
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date'],
            'timetable_id' => ['nullable', 'integer', Rule::exists('timetables', 'id')->where('tenant_id', $tenantId)],
            'school_year_id' => ['nullable', 'integer', Rule::exists('school_years', 'id')->where('tenant_id', $tenantId)],
            'academic_period_id' => ['nullable', 'integer', Rule::exists('academic_periods', 'id')->where('tenant_id', $tenantId)],
            'classe_id' => ['nullable', 'integer', Rule::exists('classes', 'id')->where('tenant_id', $tenantId)],
            'salle_id' => ['nullable', 'integer', Rule::exists('salles', 'id')->where('tenant_id', $tenantId)],
            'enseignant_id' => ['nullable', 'integer', Rule::exists('enseignants', 'id')->where('tenant_id', $tenantId)],
            'matiere_id' => ['nullable', 'integer', Rule::exists('matieres', 'id')->where('tenant_id', $tenantId)],
            'week_pattern' => ['nullable', Rule::in(['standard', 'A', 'B'])],
            'status' => ['nullable', Rule::in(['draft', 'published', 'cancelled', 'legacy'])],
        ];
    }
}

