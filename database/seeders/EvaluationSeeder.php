<?php

namespace Database\Seeders;

use App\Models\AcademicPeriod;
use App\Models\Eleve;
use App\Models\Evaluation;
use App\Models\Matiere;
use Illuminate\Database\Seeder;

class EvaluationSeeder extends Seeder
{
    public function run(): void
    {
        $types = ['Devoir', 'Controle', 'Examen'];

        foreach (Eleve::query()->get() as $eleve) {
            $matieres = Matiere::query()->where('tenant_id', $eleve->tenant_id)->pluck('nom');
            $periods = AcademicPeriod::query()->where('tenant_id', $eleve->tenant_id)->get();

            foreach ($matieres->take(5) as $matiere) {
                $period = $periods->isNotEmpty() ? $periods->random() : null;
                Evaluation::create([
                    'tenant_id' => $eleve->tenant_id,
                    'eleve_id' => $eleve->id,
                    'academic_period_id' => $period?->id,
                    'matiere' => $matiere,
                    'type' => $types[array_rand($types)],
                    'note' => rand(5, 20),
                    'date' => now()->subDays(rand(0, 90))->toDateString(),
                    'commentaire' => 'Observation test',
                ]);
            }
        }
    }
}
