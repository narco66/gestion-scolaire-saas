<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class FamilleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nom'           => $this->faker->lastName,
            'responsable_1' => $this->faker->lastName,
            'responsable_2' => $this->faker->lastName,
            'telephone'     => $this->faker->phoneNumber,
            'email'         => $this->faker->unique()->safeEmail,
            'adresse'       => $this->faker->address,
            'code'          => strtoupper($this->faker->bothify('FML-####')),
            'statut'        => $this->faker->randomElement(['active', 'inactive']),
            'tenant_id'     => function () {
                // Méthode professionnelle : soit vous avez déjà un tenant, soit vous en créez un nouveau
                // Ici, on récupère le premier tenant existant, sinon on en crée un
                return \App\Models\Tenant::query()->inRandomOrder()->value('id')
                    ?? \App\Models\Tenant::factory()->create()->id;
            },
        ];
    }
}
