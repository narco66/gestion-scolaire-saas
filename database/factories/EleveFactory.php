<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Tenant;
use App\Models\Famille;
use App\Models\Classe;

class EleveFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::query()->inRandomOrder()->value('id')
                ?? Tenant::factory()->create()->id,
            'matricule' => 'ELV-' . $this->faker->unique()->numberBetween(10000, 99999),
            'nom' => $this->faker->lastName,
            'prenom' => $this->faker->firstName,
            'sexe' => $this->faker->randomElement(['M', 'F']),
            'date_naissance' => $this->faker->date(),
            'lieu_naissance' => $this->faker->city,
            'adresse' => $this->faker->address,
            'telephone' => $this->faker->phoneNumber,
            'email' => $this->faker->unique()->safeEmail,
            'photo' => '?',
            'famille_id' => Famille::query()->inRandomOrder()->value('id')
                ?? Famille::factory()->create()->id,
            'classe_id' => Classe::query()->inRandomOrder()->value('id')
                ?? null,
        ];
    }
}
