<?php

namespace App\Http\Requests\Timetable;

use App\Models\TimetableEntry;
use App\Models\TimetableReplacement;
use App\Services\TimetableConflictService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTimetableReplacementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tenantId = (int) ($this->user()?->tenant_id ?? 0);

        return [
            'timetable_entry_id' => ['required', 'integer', Rule::exists('timetable_entries', 'id')->where('tenant_id', $tenantId)],
            'replacement_date' => ['required', 'date'],
            'replacement_enseignant_id' => ['nullable', 'integer', Rule::exists('enseignants', 'id')->where('tenant_id', $tenantId)],
            'replacement_salle_id' => ['nullable', 'integer', Rule::exists('salles', 'id')->where('tenant_id', $tenantId)],
            'replacement_matiere_id' => ['nullable', 'integer', Rule::exists('matieres', 'id')->where('tenant_id', $tenantId)],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'status' => ['nullable', 'in:planned,confirmed,cancelled'],
            'reason' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var TimetableEntry|null $entry */
            $entry = TimetableEntry::query()->with('timetable')->find((int) $this->input('timetable_entry_id'));
            if (! $entry) {
                return;
            }
            /** @var TimetableReplacement|null $replacement */
            $replacement = $this->route('timetableReplacement');

            $payload = $this->validated();
            $payload['tenant_id'] = (int) ($this->user()?->tenant_id ?? 0);
            $payload['timetable_id'] = $entry->timetable_id;
            $payload['replacement_for_entry_id'] = $entry->id;
            $payload['replacement_id'] = $replacement?->id;
            $payload['entry_date'] = $payload['replacement_date'];
            $payload['day_of_week'] = (int) $entry->day_of_week;
            $payload['classe_id'] = (int) $entry->classe_id;
            $payload['enseignant_id'] = (int) $entry->enseignant_id;
            $payload['salle_id'] = (int) $entry->salle_id;
            $payload['start_time'] = $payload['start_time'] ?? substr((string) $entry->start_time, 0, 5);
            $payload['end_time'] = $payload['end_time'] ?? substr((string) $entry->end_time, 0, 5);

            /** @var TimetableConflictService $service */
            $service = app(TimetableConflictService::class);
            $conflicts = $service->detectConflicts($payload, $entry);
            $messages = $service->conflictMessages($conflicts);

            if ($messages !== []) {
                $validator->errors()->add('replacement_date', implode(' ', $messages));
            }
        });
    }
}
