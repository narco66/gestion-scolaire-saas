<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;

class ReopenFinancialPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'reopen_reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'reopen_reason.required' => 'La raison de réouverture est obligatoire.',
            'reopen_reason.min'      => 'La raison doit comporter au moins 5 caractères.',
        ];
    }
}
