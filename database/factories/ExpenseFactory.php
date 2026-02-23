<?php

namespace Database\Factories;

use App\Models\BankAccount;
use App\Models\Cashbox;
use App\Models\ExpenseCategory;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExpenseFactory extends Factory
{
    public function definition(): array
    {
        $tenantId = Tenant::query()->inRandomOrder()->value('id') ?? Tenant::factory()->create()->id;
        return [
            'tenant_id' => $tenantId,
            'expense_category_id' => ExpenseCategory::query()->where('tenant_id', $tenantId)->inRandomOrder()->value('id'),
            'cashbox_id' => Cashbox::query()->where('tenant_id', $tenantId)->inRandomOrder()->value('id'),
            'bank_account_id' => null,
            'number' => 'DEP-' . now()->year . '-' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
            'expense_date' => now()->toDateString(),
            'amount' => $this->faker->numberBetween(1000, 100000),
            'currency' => 'XOF',
            'status' => 'valide',
            'vendor_name' => $this->faker->company,
            'payment_mode' => $this->faker->randomElement(['especes', 'virement']),
            'reference' => 'REF-' . strtoupper($this->faker->bothify('??####')),
            'description' => $this->faker->sentence(),
            'support_path' => null,
            'created_by_user_id' => User::query()->where('tenant_id', $tenantId)->value('id'),
            'cancelled_by_user_id' => null,
            'cancelled_at' => null,
            'cancellation_reason' => null,
            'meta' => null,
        ];
    }
}
