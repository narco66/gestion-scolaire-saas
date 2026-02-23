<?php

namespace App\Http\Requests\ExpenseCategory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseCategoryRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        $tenantId = $this->user()?->tenant_id;
        return [
            'code' => ['required', 'string', 'max:40', Rule::unique('expense_categories', 'code')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}

