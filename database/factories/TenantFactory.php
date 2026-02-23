<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        return [
            'nom'     => $this->faker->company,
            'domaine' => $this->faker->unique()->domainName,
            'actif'   => $this->faker->boolean(90), // 90% de chances d’être actif
        ];
    }
}
