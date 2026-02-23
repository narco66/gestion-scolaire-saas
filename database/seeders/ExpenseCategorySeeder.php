<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['code' => 'FOURNITURES', 'name' => 'Fournitures'],
            ['code' => 'MAINTENANCE', 'name' => 'Maintenance'],
            ['code' => 'UTILITES', 'name' => 'Eau / Electricite'],
            ['code' => 'TRANSPORT', 'name' => 'Transport'],
            ['code' => 'COMMUNICATION', 'name' => 'Communication'],
        ];

        Tenant::query()->pluck('id')->each(function ($tenantId) use ($defaults): void {
            foreach ($defaults as $row) {
                ExpenseCategory::firstOrCreate(
                    ['tenant_id' => $tenantId, 'code' => $row['code']],
                    ['name' => $row['name'], 'is_active' => true]
                );
            }
        });
    }
}

