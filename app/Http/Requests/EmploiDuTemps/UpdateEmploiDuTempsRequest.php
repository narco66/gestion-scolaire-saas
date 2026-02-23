<?php

namespace App\Http\Requests\EmploiDuTemps;

use App\Models\EmploiDuTemps;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateEmploiDuTempsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $creneau = $this->input('creneau');
        $heureDebut = $this->input('heure_debut');
        $heureFin = $this->input('heure_fin');

        if (! $heureDebut && ! $heureFin && is_string($creneau) && str_contains($creneau, '-')) {
            [$start, $end] = explode('-', $creneau, 2);
            $this->merge([
                'heure_debut' => trim($start),
                'heure_fin' => trim($end),
            ]);
        }

        if (! $creneau && $heureDebut && $heureFin) {
            $this->merge(['creneau' => $heureDebut . '-' . $heureFin]);
        }
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tenantId = (int) ($this->user()?->tenant_id ?? 0);

        return [
            'classe_id' => ['required', 'integer', Rule::exists('classes', 'id')->where('tenant_id', $tenantId)],
            'enseignant_id' => ['required', 'integer', Rule::exists('enseignants', 'id')->where('tenant_id', $tenantId)],
            'salle_id' => ['required', 'integer', Rule::exists('salles', 'id')->where('tenant_id', $tenantId)],
            'jour' => ['required', 'string', 'max:20'],
            'heure_debut' => ['required', 'date_format:H:i'],
            'heure_fin' => ['required', 'date_format:H:i', 'after:heure_debut'],
            'creneau' => ['nullable', 'string', 'max:20'],
            'matiere' => ['required', 'string', 'max:50'],
            'remarques' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $tenantId = (int) ($this->user()?->tenant_id ?? 0);
            $jour = (string) $this->input('jour');
            $heureDebut = (string) $this->input('heure_debut');
            $heureFin = (string) $this->input('heure_fin');
            $classeId = (int) $this->input('classe_id');
            $enseignantId = (int) $this->input('enseignant_id');
            $salleId = (int) $this->input('salle_id');
            $currentId = (int) optional($this->route('emploi'))->id;

            $hasConflict = EmploiDuTemps::query()
                ->where('tenant_id', $tenantId)
                ->where('jour', $jour)
                ->whereKeyNot($currentId)
                ->where('heure_debut', '<', $heureFin)
                ->where('heure_fin', '>', $heureDebut)
                ->where(function ($query) use ($classeId, $enseignantId, $salleId): void {
                    $query->where('classe_id', $classeId)
                        ->orWhere('enseignant_id', $enseignantId)
                        ->orWhere('salle_id', $salleId);
                })
                ->exists();

            if ($hasConflict) {
                $validator->errors()->add('heure_debut', 'Conflit d\'emploi du temps (classe, enseignant ou salle deja occupe(e) sur ce creneau).');
            }
        });
    }

    public function messages(): array
    {
        return [
            'heure_fin.after' => 'L heure de fin doit etre strictement superieure a l heure de debut.',
            'heure_debut.date_format' => 'Le format de l heure de debut est invalide (HH:MM).',
            'heure_fin.date_format' => 'Le format de l heure de fin est invalide (HH:MM).',
        ];
    }
}
