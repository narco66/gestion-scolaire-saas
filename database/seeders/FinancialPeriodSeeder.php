<?php

namespace Database\Seeders;

use App\Models\AcademicPeriod;
use App\Models\FinancialPeriod;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Database\Seeder;

class FinancialPeriodSeeder extends Seeder
{
    public function run(): void
    {
        foreach (User::query()->select('tenant_id')->distinct()->pluck('tenant_id')->filter() as $tenantId) {
            $actor = User::query()->where('tenant_id', $tenantId)->first();
            $schoolYear = SchoolYear::query()->where('tenant_id', $tenantId)->where('is_active', true)->first();
            $period = AcademicPeriod::query()->where('tenant_id', $tenantId)->latest('id')->first();

            FinancialPeriod::query()->firstOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'name' => 'Periode ouverte operations '.now()->year,
                    'scope' => 'all',
                    'start_date' => now()->startOfYear()->toDateString(),
                    'end_date' => now()->endOfYear()->toDateString(),
                ],
                [
                    'status' => 'open',
                    'allow_admin_override' => true,
                    'school_year_id' => $schoolYear?->id,
                    'academic_period_id' => null,
                    'notes' => 'Periode ouverte seedee',
                    'created_by_user_id' => $actor?->id,
                ]
            );

            if ($period) {
                FinancialPeriod::query()->firstOrCreate(
                    [
                        'tenant_id' => $tenantId,
                        'name' => 'Cloture demo '.$period->name,
                        'scope' => 'payments',
                        'start_date' => $period->start_date->toDateString(),
                        'end_date' => $period->end_date->toDateString(),
                    ],
                    [
                        'status' => 'closed',
                        'allow_admin_override' => true,
                        'school_year_id' => $schoolYear?->id,
                        'academic_period_id' => $period->id,
                        'notes' => 'Periode fermee seedee',
                        'created_by_user_id' => $actor?->id,
                        'closed_by_user_id' => $actor?->id,
                        'closed_at' => now()->subDays(1),
                        'closure_reason' => 'Jeu de donnees de demonstration',
                    ]
                );
            }
        }
    }
}
