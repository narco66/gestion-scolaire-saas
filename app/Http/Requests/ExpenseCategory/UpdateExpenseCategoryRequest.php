<?php

namespace App\Http\Requests\ExpenseCategory;

use App\Models\ExpenseCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExpenseCategoryRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        /** @var ExpenseCategory|null $expenseCategory */
        $expenseCategory = $this->route('expenseCategory');
        $tenantId = $this->user()?->tenant_id;
        return [
            'code' => ['required', 'string', 'max:40', Rule::unique('expense_categories', 'code')->ignore($expenseCategory?->id)->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}

