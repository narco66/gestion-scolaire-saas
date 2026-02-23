<?php

namespace App\Http\Requests\Enseignant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEnseignantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tenantId = (int) ($this->user()?->tenant_id ?? 0);

        return [
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'matiere' => ['nullable', 'string', 'max:100'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'specialisation' => ['nullable', 'string', 'max:255'],
            'utilisateur_id' => ['nullable', 'integer', Rule::exists('utilisateurs', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'heures_sup' => ['nullable', 'integer', 'min:0'],
            'matieres' => ['nullable', 'array'],
            'matieres.*' => ['integer', Rule::exists('matieres', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'classes' => ['nullable', 'array'],
            'classes.*' => ['integer', Rule::exists('classes', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
        ];
    }
}
