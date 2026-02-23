<?php

namespace Database\Factories;

use App\Models\AcademicPeriod;
use App\Models\Classe;
use App\Models\FeeCategory;
use App\Models\SchoolYear;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class FeeScheduleFactory extends Factory
{
    public function definition(): array
    {
        $tenantId = Tenant::query()->inRandomOrder()->value('id') ?? Tenant::factory()->create()->id;
        $schoolYearId = SchoolYear::query()->where('tenant_id', $tenantId)->inRandomOrder()->value('id');
        return [
            'tenant_id' => $tenantId,
            'fee_category_id' => FeeCategory::query()->where('tenant_id', $tenantId)->inRandomOrder()->value('id'),
            'school_year_id' => $schoolYearId,
            'academic_period_id' => $schoolYearId ? AcademicPeriod::query()->where('tenant_id', $tenantId)->where('school_year_id', $schoolYearId)->inRandomOrder()->value('id') : null,
            'classe_id' => Classe::query()->where('tenant_id', $tenantId)->inRandomOrder()->value('id'),
            'billing_frequency' => $this->faker->randomElement(['one_shot', 'monthly', 'trimester', 'annual']),
            'amount' => $this->faker->numberBetween(5000, 100000),
            'version' => 1,
            'effective_from' => now()->startOfMonth()->toDateString(),
            'effective_to' => now()->addMonths(10)->toDateString(),
            'is_active' => true,
            'meta' => ['seed' => true],
            'created_by' => User::query()->where('tenant_id', $tenantId)->value('id'),
        ];
    }
}
