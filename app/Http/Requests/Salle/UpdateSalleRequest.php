<?php

namespace App\Http\Requests\Salle;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSalleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:100'],
            'capacite' => ['required', 'integer', 'min:0'],
            'type' => ['nullable', 'string', 'max:50'],
            'equipements' => ['nullable', 'array'],
        ];
    }
}

