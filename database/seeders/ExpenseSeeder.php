<?php

namespace Database\Seeders;

use App\Models\BankAccount;
use App\Models\Cashbox;
use App\Models\ExpenseCategory;
use App\Models\User;
use App\Services\Finance\ExpenseService;
use Illuminate\Database\Seeder;

class ExpenseSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(ExpenseService::class);

        foreach (ExpenseCategory::query()->with('tenant')->get()->groupBy('tenant_id') as $tenantId => $categories) {
            $actor = User::query()->where('tenant_id', $tenantId)->first();
            if (! $actor) {
                continue;
            }

            $cashbox = Cashbox::query()->where('tenant_id', $tenantId)->where('is_default', true)->first()
                ?? Cashbox::query()->where('tenant_id', $tenantId)->first();
            $bank = BankAccount::query()->where('tenant_id', $tenantId)->where('is_default', true)->first()
                ?? BankAccount::query()->where('tenant_id', $tenantId)->first();

            $created = collect();
            foreach ($categories->take(4) as $category) {
                $created->push($service->create([
                    'expense_category_id' => $category->id,
                    'cashbox_id' => $cashbox?->id,
                    'bank_account_id' => $cashbox ? null : $bank?->id,
                    'expense_date' => now()->subDays(rand(1, 45))->toDateString(),
                    'amount' => rand(5000, 50000),
                    'currency' => 'XOF',
                    'vendor_name' => 'Fournisseur '.$category->code,
                    'payment_mode' => $cashbox ? 'especes' : 'virement',
                    'reference' => 'DEP-SEED-'.uniqid(),
                    'description' => 'Depense seedee - '.$category->name,
                ], $actor));
            }

            // Couvrir aussi le flux d'annulation (mouvement inverse)
            if ($created->isNotEmpty()) {
                $service->cancel($created->first(), 'Annulation de test seed', $actor);
            }
        }
    }
}
