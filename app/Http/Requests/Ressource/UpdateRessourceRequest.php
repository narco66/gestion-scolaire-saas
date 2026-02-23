<?php

namespace App\Http\Requests\Ressource;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRessourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'max:100'],
            'nom' => ['required', 'string', 'max:255'],
            'etat' => ['nullable', 'string', 'max:50'],
            'affectation' => ['nullable', 'string', 'max:100'],
            'planning' => ['nullable', 'array'],
        ];
    }
}

