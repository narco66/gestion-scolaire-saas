<?php

namespace Database\Factories;

use App\Models\Eleve;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class BulletinFactory extends Factory
{
    public function definition(): array
    {
        $periodes = ['Trimestre 1', 'Trimestre 2', 'Trimestre 3'];

        $eleve = Eleve::query()->inRandomOrder()->first();
        $tenantId = $eleve?->tenant_id
            ?? Tenant::query()->inRandomOrder()->value('id')
            ?? Tenant::factory()->create()->id;

        return [
            'tenant_id' => $tenantId,
            'eleve_id' => $eleve?->id,
            'periode' => $this->faker->randomElement($periodes),
            'moyenne' => $this->faker->randomFloat(2, 8, 18),
            'appreciations' => $this->faker->sentence,
            'signature' => 'Directeur',
        ];
    }
}
