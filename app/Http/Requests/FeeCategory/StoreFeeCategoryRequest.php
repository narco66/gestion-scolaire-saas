<?php

namespace App\Http\Requests\FeeCategory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeeCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tenantId = $this->user()?->tenant_id;

        return [
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('fee_categories', 'code')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'name' => ['required', 'string', 'max:120'],
            'kind' => ['required', Rule::in(['frais_scolaires', 'frais_examens', 'frais_particuliers'])],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}

