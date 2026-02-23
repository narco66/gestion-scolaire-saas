<?php

namespace Database\Factories;

use App\Models\Eleve;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class AbsenceFactory extends Factory
{
    public function definition(): array
    {
        $eleve = Eleve::query()->inRandomOrder()->first();
        $tenantId = $eleve?->tenant_id
            ?? Tenant::query()->inRandomOrder()->value('id')
            ?? Tenant::factory()->create()->id;

        return [
            'tenant_id' => $tenantId,
            'eleve_id' => $eleve?->id,
            'date' => $this->faker->dateTimeBetween('-3 months', 'now'),
            'duree' => $this->faker->numberBetween(1, 3),
            'motif' => $this->faker->randomElement(['Maladie', 'Retard', 'Famille']),
            'justifie' => $this->faker->boolean(70),
            'piece_jointe' => null,
        ];
    }
}
