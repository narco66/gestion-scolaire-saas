<?php

namespace App\Http\Requests\Timetable;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTimetableExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tenantId = (int) ($this->user()?->tenant_id ?? 0);

        return [
            'timetable_id' => ['nullable', 'integer', Rule::exists('timetables', 'id')->where('tenant_id', $tenantId)],
            'exception_date' => ['required', 'date'],
            'label' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:holiday,event,exam,closure,custom'],
            'scope' => ['required', 'in:all,class,teacher,room'],
            'classe_id' => ['nullable', 'integer', Rule::exists('classes', 'id')->where('tenant_id', $tenantId)],
            'enseignant_id' => ['nullable', 'integer', Rule::exists('enseignants', 'id')->where('tenant_id', $tenantId)],
            'salle_id' => ['nullable', 'integer', Rule::exists('salles', 'id')->where('tenant_id', $tenantId)],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'blocks_scheduling' => ['nullable', 'boolean'],
            'status' => ['nullable', 'in:active,cancelled'],
            'notes' => ['nullable', 'string'],
        ];
    }
}

