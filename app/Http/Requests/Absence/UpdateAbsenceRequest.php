<?php

namespace App\Http\Requests\Absence;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAbsenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tenantId = (int) ($this->user()?->tenant_id ?? 0);

        return [
            'eleve_id' => ['required', 'integer', Rule::exists('eleves', 'id')->where('tenant_id', $tenantId)],
            'date' => ['required', 'date'],
            'motif' => ['nullable', 'string'],
            'duree' => ['required', 'integer', 'min:1'],
            'justifie' => ['nullable', 'boolean'],
            'piece_jointe' => ['nullable', 'string'],
        ];
    }
}
