<?php

namespace Database\Seeders;

use App\Models\SchoolYear;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class SchoolYearSeeder extends Seeder
{
    public function run(): void
    {
        $year = (int) now()->year;

        Tenant::query()->pluck('id')->each(function ($tenantId) use ($year): void {
            $ranges = [
                [$year - 1, $year, false],
                [$year, $year + 1, true],
            ];

            foreach ($ranges as [$start, $end, $active]) {
                SchoolYear::query()->updateOrCreate(
                    ['tenant_id' => $tenantId, 'name' => sprintf('%d-%d', $start, $end)],
                    [
                        'start_date' => sprintf('%d-09-01', $start),
                        'end_date' => sprintf('%d-07-15', $end),
                        'is_active' => $active,
                    ]
                );
            }
        });
    }
}
