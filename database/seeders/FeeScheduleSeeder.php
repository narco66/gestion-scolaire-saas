<?php

namespace Database\Seeders;

use App\Models\AcademicPeriod;
use App\Models\Classe;
use App\Models\FeeCategory;
use App\Models\FeeSchedule;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Database\Seeder;

class FeeScheduleSeeder extends Seeder
{
    public function run(): void
    {
        SchoolYear::query()->get()->each(function (SchoolYear $schoolYear): void {
            $tenantId = (int) $schoolYear->tenant_id;
            $categories = FeeCategory::query()->where('tenant_id', $tenantId)->where('is_active', true)->get();
            $classes = Classe::query()->where('tenant_id', $tenantId)->get();
            $periods = AcademicPeriod::query()->where('tenant_id', $tenantId)->where('school_year_id', $schoolYear->id)->get();
            $creatorId = User::query()->where('tenant_id', $tenantId)->value('id');

            if ($categories->isEmpty() || $classes->isEmpty()) {
                return;
            }

            foreach ($classes->take(6) as $classe) {
                foreach ($categories as $category) {
                    $frequency = $category->kind === 'frais_scolaires' ? 'monthly' : 'one_shot';
                    $amount = match ($category->code) {
                        'SCOLARITE' => rand(25000, 80000),
                        'EXAMEN' => rand(5000, 15000),
                        'CANTINE' => rand(10000, 30000),
                        'TRANSPORT' => rand(8000, 25000),
                        default => rand(5000, 20000),
                    };

                    FeeSchedule::query()->firstOrCreate(
                        [
                            'tenant_id' => $tenantId,
                            'fee_category_id' => $category->id,
                            'school_year_id' => $schoolYear->id,
                            'academic_period_id' => null,
                            'classe_id' => $classe->id,
                            'billing_frequency' => $frequency,
                            'version' => 1,
                        ],
                        [
                            'amount' => $amount,
                            'effective_from' => $schoolYear->start_date,
                            'effective_to' => $schoolYear->end_date,
                            'is_active' => true,
                            'meta' => ['seeded' => true],
                            'created_by' => $creatorId,
                        ]
                    );

                    if ($category->code === 'EXAMEN' && $periods->isNotEmpty()) {
                        $period = $periods->random();
                        FeeSchedule::query()->firstOrCreate(
                            [
                                'tenant_id' => $tenantId,
                                'fee_category_id' => $category->id,
                                'school_year_id' => $schoolYear->id,
                                'academic_period_id' => $period->id,
                                'classe_id' => $classe->id,
                                'billing_frequency' => 'one_shot',
                                'version' => 1,
                            ],
                            [
                                'amount' => rand(7000, 18000),
                                'effective_from' => $period->start_date,
                                'effective_to' => $period->end_date,
                                'is_active' => true,
                                'meta' => ['seeded' => true, 'period_specific' => true],
                                'created_by' => $creatorId,
                            ]
                        );
                    }
                }
            }
        });
    }
}
