<?php

namespace Tests\Feature\Finance;

use App\Models\Cashbox;
use App\Models\ExpenseCategory;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExpensesModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_and_cancels_expense_with_cash_movements(): void
    {
        $tenant = Tenant::create(['nom' => 'Ecole Dep', 'domaine' => 'ecole-dep.local', 'actif' => true]);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'email' => 'dep@example.test']);
        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        $cashbox = Cashbox::create([
            'tenant_id' => $tenant->id,
            'code' => 'CAISSE-DEP',
            'name' => 'Caisse depense',
            'currency' => 'XOF',
            'opening_balance' => 100000,
            'current_balance' => 100000,
            'is_active' => true,
            'is_default' => true,
        ]);

        $category = ExpenseCategory::create([
            'tenant_id' => $tenant->id,
            'code' => 'FOURN',
            'name' => 'Fournitures',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('expenses.store'), [
                'expense_category_id' => $category->id,
                'cashbox_id' => $cashbox->id,
                'expense_date' => '2026-02-22',
                'amount' => 15000,
                'currency' => 'XOF',
                'vendor_name' => 'Papeterie',
                'payment_mode' => 'especes',
                'reference' => 'DEP-TEST-1',
                'description' => 'Achat cahiers',
            ])
            ->assertRedirect();

        $expense = \App\Models\Expense::query()->firstOrFail();
        $cashbox->refresh();

        $this->assertSame('valide', $expense->status);
        $this->assertEquals(85000, (float) $cashbox->current_balance);
        $this->assertDatabaseHas('cash_movements', [
            'source_type' => \App\Models\Expense::class,
            'source_id' => $expense->id,
            'movement_type' => 'decaissement',
            'amount' => '15000.00',
        ]);

        $this->actingAs($user)
            ->post(route('expenses.cancel', $expense), [
                'cancellation_reason' => 'Erreur de saisie',
            ])
            ->assertRedirect(route('expenses.show', $expense));

        $expense->refresh();
        $cashbox->refresh();

        $this->assertSame('annule', $expense->status);
        $this->assertNotNull($expense->cancelled_at);
        $this->assertEquals(100000, (float) $cashbox->current_balance);
        $this->assertDatabaseHas('cash_movements', [
            'source_type' => \App\Models\Expense::class,
            'source_id' => $expense->id,
            'movement_type' => 'encaissement',
            'amount' => '15000.00',
        ]);
    }
}

