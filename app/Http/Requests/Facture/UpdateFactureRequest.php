<?php

namespace App\Http\Requests\Facture;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFactureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $factureId = $this->route('facture')?->id;

        return [
            'numero' => ['required', 'string', 'max:100', Rule::unique('factures', 'numero')->ignore($factureId)],
            'eleve_id' => ['required', 'integer', 'exists:eleves,id'],
            'montant' => ['required', 'numeric', 'min:0'],
            'date_emission' => ['required', 'date'],
            'statut' => ['nullable', 'string', 'in:impayee,payee,partielle'],
            'description' => ['nullable', 'string', 'max:1000'],
            'echeance' => ['nullable', 'date', 'after_or_equal:date_emission'],
            'remise' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
