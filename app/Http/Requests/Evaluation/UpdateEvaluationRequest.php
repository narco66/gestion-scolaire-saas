<?php

namespace App\Http\Requests\Evaluation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEvaluationRequest extends FormRequest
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
            'academic_period_id' => ['nullable', 'integer', Rule::exists('academic_periods', 'id')->where('tenant_id', $tenantId)],
            'matiere' => ['required', 'string', 'max:100'],
            'note' => ['required', 'numeric', 'min:0', 'max:20'],
            'type' => ['required', 'string', 'in:Devoir,Controle,Examen,Rattrapage'],
            'date' => ['required', 'date'],
            'commentaire' => ['nullable', 'string'],
        ];
    }
}
