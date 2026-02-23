<?php

namespace Database\Seeders;

use App\Models\BankAccount;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class BankAccountSeeder extends Seeder
{
    public function run(): void
    {
        Tenant::query()->pluck('id')->each(function ($tenantId): void {
            BankAccount::query()->firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => 'BANK-DEFAULT'],
                [
                    'bank_name' => 'Banque Demo',
                    'account_name' => 'Compte exploitation',
                    'account_number' => '0000000000',
                    'currency' => 'XOF',
                    'current_balance' => 0,
                    'is_active' => true,
                    'is_default' => true,
                ]
            );
        });
    }
}

