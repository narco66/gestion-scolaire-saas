<?php

namespace Database\Factories;

use App\Models\SchoolYear;
use Illuminate\Database\Eloquent\Factories\Factory;

class AcademicPeriodFactory extends Factory
{
    public function definition(): array
    {
        $schoolYear = SchoolYear::query()->inRandomOrder()->first() ?? SchoolYear::factory()->create();
        return [
            'tenant_id' => $schoolYear->tenant_id,
            'school_year_id' => $schoolYear->id,
            'name' => $this->faker->randomElement(['Trimestre 1', 'Trimestre 2', 'Trimestre 3']),
            'type' => 'trimester',
            'start_date' => $schoolYear->start_date,
            'end_date' => $schoolYear->end_date,
            'is_closed' => false,
        ];
    }
}
