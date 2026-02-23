<?php

namespace Database\Factories;

use App\Models\Eleve;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class FactureFactory extends Factory
{
    public function definition(): array
    {
        $statuts = ['impayee', 'payee', 'partielle'];

        $eleve = Eleve::query()->inRandomOrder()->first();
        $tenantId = $eleve?->tenant_id
            ?? Tenant::query()->inRandomOrder()->value('id')
            ?? Tenant::factory()->create()->id;

        return [
            'numero' => 'FCT' . $this->faker->unique()->numberBetween(100000, 999999),
            'tenant_id' => $tenantId,
            'eleve_id' => $eleve?->id,
            'date_emission' => $this->faker->date('Y-m-d'),
            'montant' => $this->faker->numberBetween(30000, 120000),
            'statut' => $this->faker->randomElement($statuts),
            'description' => $this->faker->optional()->sentence,
            'echeance' => $this->faker->optional()->date('Y-m-d'),
            'remise' => 0,
        ];
    }
}


