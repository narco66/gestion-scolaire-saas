<?php

namespace Database\Seeders;

use App\Models\AcademicPeriod;
use App\Models\SchoolYear;
use Illuminate\Database\Seeder;

class AcademicPeriodSeeder extends Seeder
{
    public function run(): void
    {
        SchoolYear::query()->get()->each(function (SchoolYear $schoolYear): void {
            $startYear = (int) $schoolYear->start_date->format('Y');
            $endYear = (int) $schoolYear->end_date->format('Y');

            $periods = [
                ['name' => 'Trimestre 1', 'type' => 'trimester', 'start' => "$startYear-09-01", 'end' => "$startYear-12-20", 'closed' => false],
                ['name' => 'Trimestre 2', 'type' => 'trimester', 'start' => "$endYear-01-05", 'end' => "$endYear-03-31", 'closed' => false],
                ['name' => 'Trimestre 3', 'type' => 'trimester', 'start' => "$endYear-04-01", 'end' => "$endYear-06-30", 'closed' => false],
            ];

            foreach ($periods as $period) {
                AcademicPeriod::query()->updateOrCreate(
                    ['school_year_id' => $schoolYear->id, 'name' => $period['name']],
                    [
                        'tenant_id' => $schoolYear->tenant_id,
                        'type' => $period['type'],
                        'start_date' => $period['start'],
                        'end_date' => $period['end'],
                        'is_closed' => $period['closed'],
                    ]
                );
            }
        });
    }
}
