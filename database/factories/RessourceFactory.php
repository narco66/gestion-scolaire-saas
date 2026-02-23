<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class RessourceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::query()->inRandomOrder()->value('id') ?? Tenant::factory()->create()->id,
            'type' => $this->faker->randomElement(['ordinateur', 'videoprojecteur', 'livre', 'tablette']),
            'nom' => $this->faker->unique()->words(3, true),
            'etat' => $this->faker->randomElement(['disponible', 'maintenance', 'affecte']),
            'affectation' => $this->faker->optional()->randomElement(['Salle A1', 'Bibliotheque', 'Labo']),
            'planning' => [],
        ];
    }
}
