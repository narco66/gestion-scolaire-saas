<?php

namespace App\Http\Requests\Bulletin;

use App\Models\Bulletin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateBulletinRequest extends FormRequest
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
            'periode' => ['required', 'string', 'max:100'],
            'moyenne' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'appreciations' => ['nullable', 'string'],
            'signature' => ['nullable', 'string', 'max:120'],
            'pdf' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $tenantId = (int) ($this->user()?->tenant_id ?? 0);
            $eleveId = (int) $this->input('eleve_id');
            $periodId = $this->input('academic_period_id');
            $currentId = (int) optional($this->route('bulletin'))->id;

            if (empty($periodId)) {
                return;
            }

            $exists = Bulletin::query()
                ->where('tenant_id', $tenantId)
                ->where('eleve_id', $eleveId)
                ->where('academic_period_id', (int) $periodId)
                ->whereKeyNot($currentId)
                ->exists();

            if ($exists) {
                $validator->errors()->add('academic_period_id', 'Un bulletin existe deja pour cet eleve sur cette periode academique.');
            }
        });
    }
}
