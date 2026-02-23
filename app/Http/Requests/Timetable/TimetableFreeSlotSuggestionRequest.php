<?php

namespace App\Http\Requests\Timetable;

use App\Models\TimeSlot;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TimetableFreeSlotSuggestionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('time_slot_id') && (! $this->filled('start_time') || ! $this->filled('end_time'))) {
            $slot = TimeSlot::query()->find((int) $this->input('time_slot_id'));
            if ($slot) {
                $this->merge([
                    'start_time' => substr((string) $slot->start_time, 0, 5),
                    'end_time' => substr((string) $slot->end_time, 0, 5),
                ]);
            }
        }
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tenantId = (int) ($this->user()?->tenant_id ?? 0);

        return [
            'entry_id' => ['nullable', 'integer', Rule::exists('timetable_entries', 'id')->where('tenant_id', $tenantId)],
            'timetable_id' => ['nullable', 'integer', Rule::exists('timetables', 'id')->where('tenant_id', $tenantId)],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'time_slot_id' => ['nullable', 'integer', Rule::exists('time_slots', 'id')->where('tenant_id', $tenantId)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'classe_id' => ['required', 'integer', Rule::exists('classes', 'id')->where('tenant_id', $tenantId)],
            'enseignant_id' => ['required', 'integer', Rule::exists('enseignants', 'id')->where('tenant_id', $tenantId)],
            'salle_id' => ['required', 'integer', Rule::exists('salles', 'id')->where('tenant_id', $tenantId)],
            'entry_date' => ['nullable', 'date'],
        ];
    }
}

