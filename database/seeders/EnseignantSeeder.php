<?php

namespace Database\Seeders;

use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Matiere;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EnseignantSeeder extends Seeder
{
    public function run(): void
    {
        Enseignant::factory(20)->create()->each(function (Enseignant $enseignant): void {
            $matieres = Matiere::query()->where('tenant_id', $enseignant->tenant_id)->get();
            $classes = Classe::query()->where('tenant_id', $enseignant->tenant_id)->get();

            $selectedMatieres = collect();
            if ($matieres->isNotEmpty()) {
                $selectedMatieres = $matieres->random(min(rand(1, 3), $matieres->count()));
                $enseignant->matieres()->syncWithoutDetaching($selectedMatieres->pluck('id')->all());
                if (empty($enseignant->matiere)) {
                    $enseignant->update(['matiere' => $selectedMatieres->first()->nom]);
                }
            }

            if ($classes->isNotEmpty() && $selectedMatieres->isNotEmpty()) {
                $selectedClasses = $classes->random(min(rand(1, 3), $classes->count()));
                foreach ($selectedClasses as $classe) {
                    DB::table('enseignant_classe')->updateOrInsert(
                        [
                            'tenant_id' => $enseignant->tenant_id,
                            'enseignant_id' => $enseignant->id,
                            'classe_id' => $classe->id,
                        ],
                        [
                            'matiere' => $selectedMatieres->random()->nom,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            }
        });
    }
}
