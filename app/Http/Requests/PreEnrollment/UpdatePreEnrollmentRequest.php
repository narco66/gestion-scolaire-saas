<?php

namespace App\Http\Requests\PreEnrollment;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePreEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'desired_class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'student_last_name' => ['required', 'string', 'max:100'],
            'student_first_name' => ['required', 'string', 'max:100'],
            'gender' => ['nullable', 'string', 'in:M,F'],
            'birth_date' => ['required', 'date'],
            'birth_place' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'guardian_email' => ['nullable', 'email', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
