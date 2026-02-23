<?php

namespace Database\Factories;

use App\Models\AcademicPeriod;
use App\Models\SchoolYear;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class FinancialPeriodFactory extends Factory
{
    public function definition(): array
    {
        $tenantId = Tenant::query()->inRandomOrder()->value('id') ?? Tenant::factory()->create()->id;
        $schoolYearId = SchoolYear::query()->where('tenant_id', $tenantId)->inRandomOrder()->value('id');
        return [
            'tenant_id' => $tenantId,
            'name' => 'Periode ' . strtoupper($this->faker->lexify('????')),
            'scope' => $this->faker->randomElement(['all', 'payments', 'expenses', 'payroll']),
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfMonth()->toDateString(),
            'status' => 'open',
            'allow_admin_override' => true,
            'school_year_id' => $schoolYearId,
            'academic_period_id' => $schoolYearId ? AcademicPeriod::query()->where('tenant_id', $tenantId)->where('school_year_id', $schoolYearId)->inRandomOrder()->value('id') : null,
            'notes' => null,
            'created_by_user_id' => User::query()->where('tenant_id', $tenantId)->value('id'),
            'closed_by_user_id' => null,
            'closed_at' => null,
            'closure_reason' => null,
            'reopened_by_user_id' => null,
            'reopened_at' => null,
            'reopen_reason' => null,
            'meta' => null,
        ];
    }
}
