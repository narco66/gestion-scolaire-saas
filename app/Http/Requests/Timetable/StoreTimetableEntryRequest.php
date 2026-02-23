<?php

namespace App\Http\Requests\Timetable;

use App\Models\TimeSlot;
use App\Models\Timetable;
use App\Services\TimetableConflictService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTimetableEntryRequest extends FormRequest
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
            'timetable_id' => ['required', 'integer', Rule::exists('timetables', 'id')->where('tenant_id', $tenantId)],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'time_slot_id' => ['nullable', 'integer', Rule::exists('time_slots', 'id')->where('tenant_id', $tenantId)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'classe_id' => ['required', 'integer', Rule::exists('classes', 'id')->where('tenant_id', $tenantId)],
            'enseignant_id' => ['required', 'integer', Rule::exists('enseignants', 'id')->where('tenant_id', $tenantId)],
            'salle_id' => ['required', 'integer', Rule::exists('salles', 'id')->where('tenant_id', $tenantId)],
            'matiere_id' => ['nullable', 'integer', Rule::exists('matieres', 'id')->where('tenant_id', $tenantId)],
            'subject_label' => ['nullable', 'string', 'max:120'],
            'group_label' => ['nullable', 'string', 'max:80'],
            'recurrence_rule' => ['nullable', 'in:weekly,biweekly_a,biweekly_b'],
            'status' => ['nullable', 'in:draft,published,cancelled'],
            'notes' => ['nullable', 'string'],
            'entry_date' => ['nullable', 'date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $timetable = Timetable::query()->find((int) $this->input('timetable_id'));
            if ($timetable && $timetable->status === 'published') {
                $validator->errors()->add('timetable_id', 'Cet emploi du temps est publie et verrouille pour modification.');
                return;
            }

            $payload = $this->validated();
            $payload['tenant_id'] = (int) ($this->user()?->tenant_id ?? 0);

            /** @var TimetableConflictService $service */
            $service = app(TimetableConflictService::class);
            $conflicts = $service->detectConflicts($payload);
            $messages = $service->conflictMessages($conflicts);

            if ($messages !== []) {
                $suggestions = $service->suggestFreeTimeSlots($payload)->take(3)->pluck('label')->all();
                $suffix = $suggestions ? ' Suggestions: '.implode(', ', $suggestions).'.' : '';
                $validator->errors()->add('start_time', implode(' ', $messages).$suffix);
            }
        });
    }
}
