<?php

namespace Database\Factories;

use App\Models\Eleve;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class EvaluationFactory extends Factory
{
    public function definition(): array
    {
        $matieres = ['Maths', 'Francais', 'SVT', 'Physique', 'Anglais'];
        $types = ['Devoir', 'Controle', 'Examen'];

        $eleve = Eleve::query()->inRandomOrder()->first();
        $tenantId = $eleve?->tenant_id
            ?? Tenant::query()->inRandomOrder()->value('id')
            ?? Tenant::factory()->create()->id;

        return [
            'tenant_id' => $tenantId,
            'eleve_id' => $eleve?->id,
            'matiere' => $this->faker->randomElement($matieres),
            'type' => $this->faker->randomElement($types),
            'note' => $this->faker->numberBetween(5, 20),
            'date' => $this->faker->dateTimeBetween('-4 months', 'now'),
            'commentaire' => $this->faker->optional()->sentence,
        ];
    }
}
