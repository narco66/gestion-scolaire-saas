<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;

class CloseFinancialPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'closure_reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'closure_reason.required' => 'La raison de clôture est obligatoire.',
            'closure_reason.min'      => 'La raison doit comporter au moins 5 caractères.',
        ];
    }
}
