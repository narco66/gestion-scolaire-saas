<?php

namespace Database\Seeders;

use App\Models\Cashbox;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class CashboxSeeder extends Seeder
{
    public function run(): void
    {
        Tenant::query()->pluck('id')->each(function ($tenantId): void {
            Cashbox::query()->firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => 'CAISSE-PRINCIPALE'],
                [
                    'name' => 'Caisse principale',
                    'currency' => 'XOF',
                    'opening_balance' => 0,
                    'current_balance' => 0,
                    'is_active' => true,
                    'is_default' => true,
                ]
            );
        });
    }
}

