<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'channel' => ['required', Rule::in(['manual', 'email', 'sms', 'whatsapp'])],
            'recipient' => ['nullable', 'string', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
            'facture_id' => ['nullable', 'integer', 'exists:factures,id'],
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'academic_period_id' => ['nullable', 'integer', 'exists:academic_periods,id'],
            'remaining_amount_snapshot' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}

