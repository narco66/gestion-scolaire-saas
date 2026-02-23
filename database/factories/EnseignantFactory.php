<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class EnseignantFactory extends Factory
{
    public function definition(): array
    {
        return [
        'tenant_id' => \App\Models\Tenant::query()->inRandomOrder()->value('id')
            ?? \App\Models\Tenant::factory()->create()->id,
        'nom'      => $this->faker->lastName,
        'prenom'   => $this->faker->firstName,
        'sexe'     => $this->faker->randomElement(['M', 'F']),
        'telephone'=> $this->faker->phoneNumber,
        'email'    => $this->faker->unique()->safeEmail,
        'matiere'  => $this->faker->randomElement(['Maths', 'Physique', 'Français', 'SVT', 'Anglais', 'Histoire']),
        'statut'   => $this->faker->randomElement(['permanent', 'vacataire']),
    ];
    }
}
