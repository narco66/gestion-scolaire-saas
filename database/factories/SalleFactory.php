<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Tenant;

class SalleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id'      => Tenant::query()->inRandomOrder()->value('id')
                ?? Tenant::factory()->create()->id,
            'nom'            => 'Salle ' . strtoupper($this->faker->unique()->bothify('##')),
            'capacite'       => $this->faker->numberBetween(20, 40),
            'equipements'    => $this->faker->optional()->randomElement([
                'Tableaux',
                'Projecteur',
                'Tableaux, Projecteur',
                'Tableaux, Projecteur, Sonorisation',
                'Projecteur, Visioconférence',
            ]),
            'description'    => $this->faker->optional()->sentence(),
            'est_disponible' => $this->faker->boolean(80),
        ];
    }
}
