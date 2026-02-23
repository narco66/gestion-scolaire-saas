<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class SchoolYearFactory extends Factory
{
    public function definition(): array
    {
        $start = $this->faker->numberBetween((int) now()->year - 2, (int) now()->year + 1);
        return [
            'tenant_id' => Tenant::query()->inRandomOrder()->value('id') ?? Tenant::factory()->create()->id,
            'name' => $start . '-' . ($start + 1),
            'start_date' => $start . '-09-01',
            'end_date' => ($start + 1) . '-07-15',
            'is_active' => false,
        ];
    }
}
