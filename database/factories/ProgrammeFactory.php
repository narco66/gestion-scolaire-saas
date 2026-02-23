<?php

namespace Database\Factories;

use App\Models\Classe;
use App\Models\Matiere;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProgrammeFactory extends Factory
{
    public function definition(): array
    {
        $tenantId = Tenant::query()->inRandomOrder()->value('id') ?? Tenant::factory()->create()->id;
        $classe = Classe::query()->where('tenant_id', $tenantId)->inRandomOrder()->first();
        $matiere = Matiere::query()->where('tenant_id', $tenantId)->inRandomOrder()->first();

        return [
            'tenant_id' => $tenantId,
            'matiere' => $matiere?->nom ?? 'Maths',
            'niveau' => $classe?->niveau ?? '6eme',
            'annee' => now()->year . '-' . (now()->year + 1),
            'progression' => $this->faker->sentence(),
            'date_debut' => now()->startOfMonth()->toDateString(),
            'date_fin' => now()->addMonths(8)->endOfMonth()->toDateString(),
        ];
    }
}
