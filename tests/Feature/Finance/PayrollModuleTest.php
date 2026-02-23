<?php

namespace Tests\Feature\Finance;

use App\Models\Cashbox;
use App\Models\Enseignant;
use App\Models\Payroll;
use App\Models\SalaryAdvance;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PayrollModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_handles_salary_advance_payroll_generation_and_salary_payment(): void
    {
        ['tenant' => $tenant, 'user' => $user, 'enseignant' => $enseignant, 'cashbox' => $cashbox] = $this->makeFixture();

        $this->actingAs($user)
            ->post(route('salary-advances.store'), [
                'enseignant_id' => $enseignant->id,
                'cashbox_id' => $cashbox->id,
                'advance_date' => '2026-02-20',
                'amount' => 30000,
                'reference' => 'ADV-TST-001',
                'description' => 'Avance de test',
            ])
            ->assertRedirect(route('salary-advances.index'));

        $advance = SalaryAdvance::query()->firstOrFail();
        $cashbox->refresh();

        $this->assertSame((int) $tenant->id, (int) $advance->tenant_id);
        $this->assertSame('open', $advance->status);
        $this->assertEquals(30000, (float) $advance->amount);
        $this->assertEquals(30000, (float) $advance->remaining_amount);
        $this->assertEquals(170000, (float) $cashbox->current_balance);
        $this->assertDatabaseHas('cash_movements', [
            'source_type' => \App\Models\SalaryAdvance::class,
            'source_id' => $advance->id,
            'movement_type' => 'decaissement',
            'cashbox_id' => $cashbox->id,
            'amount' => '30000.00',
        ]);

        $this->actingAs($user)
            ->post(route('payrolls.store'), [
                'enseignant_id' => $enseignant->id,
                'period_year' => 2026,
                'period_month' => 2,
                'base_salary' => 100000,
                'deductions_amount' => 5000,
                'advances_deducted_amount' => 20000,
                'notes' => 'Paie test',
            ])
            ->assertRedirect();

        $payroll = Payroll::query()->with(['advanceSettlements.advance'])->firstOrFail();
        $advance->refresh();

        $this->assertSame('validated', $payroll->status);
        $this->assertEquals(100000, (float) $payroll->gross_amount);
        $this->assertEquals(75000, (float) $payroll->net_amount);
        $this->assertEquals(20000, (float) $payroll->advances_deducted_amount);
        $this->assertEquals(75000, (float) $payroll->remaining_amount);
        $this->assertCount(1, $payroll->advanceSettlements);
        $this->assertEquals(20000, (float) $payroll->advanceSettlements->first()->amount);
        $this->assertEquals(10000, (float) $advance->remaining_amount);
        $this->assertSame('open', $advance->status);
        $this->assertDatabaseHas('payroll_advance_settlements', [
            'payroll_id' => $payroll->id,
            'salary_advance_id' => $advance->id,
            'amount' => '20000.00',
        ]);

        $this->actingAs($user)
            ->post(route('payrolls.pay', $payroll), [
                'cashbox_id' => $cashbox->id,
                'payment_date' => '2026-02-28',
                'amount' => 75000,
                'mode' => 'especes',
                'reference' => 'SAL-TST-001',
            ])
            ->assertRedirect(route('payrolls.show', $payroll));

        $payroll->refresh();
        $cashbox->refresh();

        $this->assertSame('paid', $payroll->status);
        $this->assertEquals(75000, (float) $payroll->paid_amount);
        $this->assertEquals(0, (float) $payroll->remaining_amount);
        $this->assertEquals(95000, (float) $cashbox->current_balance);
        $this->assertDatabaseHas('salary_payments', [
            'payroll_id' => $payroll->id,
            'enseignant_id' => $enseignant->id,
            'cashbox_id' => $cashbox->id,
            'amount' => '75000.00',
            'status' => 'valide',
        ]);

        $salaryPayment = \App\Models\SalaryPayment::query()->firstOrFail();
        $this->assertDatabaseHas('cash_movements', [
            'source_type' => \App\Models\SalaryPayment::class,
            'source_id' => $salaryPayment->id,
            'movement_type' => 'decaissement',
            'cashbox_id' => $cashbox->id,
            'amount' => '75000.00',
        ]);
    }

    public function test_it_exports_payroll_pdf(): void
    {
        ['user' => $user, 'enseignant' => $enseignant, 'cashbox' => $cashbox] = $this->makeFixture();

        $this->actingAs($user)->post(route('payrolls.store'), [
            'enseignant_id' => $enseignant->id,
            'period_year' => 2026,
            'period_month' => 3,
            'base_salary' => 50000,
        ])->assertRedirect();

        $payroll = Payroll::query()->firstOrFail();

        $this->actingAs($user)->post(route('payrolls.pay', $payroll), [
            'cashbox_id' => $cashbox->id,
            'payment_date' => '2026-03-30',
            'amount' => 50000,
            'mode' => 'especes',
        ])->assertRedirect();

        $response = $this->actingAs($user)->get(route('payrolls.print', $payroll));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    private function makeFixture(): array
    {
        $tenant = Tenant::create([
            'nom' => 'Ecole Payroll',
            'domaine' => 'ecole-payroll.local',
            'actif' => true,
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'payroll@example.test',
        ]);

        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        $enseignantId = DB::table('enseignants')->insertGetId([
            'tenant_id' => $tenant->id,
            'nom' => 'Ngoma',
            'prenom' => 'Paul',
            'sexe' => 'M',
            'telephone' => '000000000',
            'email' => 'enseignant.payroll@example.test',
            'matiere' => 'Mathematiques',
            'statut' => 'permanent',
            'qualification' => 'Licence',
            'specialisation' => 'Maths',
            'utilisateur_id' => null,
            'heures_sup' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $enseignant = Enseignant::query()->findOrFail($enseignantId);

        $cashbox = Cashbox::create([
            'tenant_id' => $tenant->id,
            'code' => 'CAISSE-PAY',
            'name' => 'Caisse Paie',
            'currency' => 'XOF',
            'opening_balance' => 200000,
            'current_balance' => 200000,
            'is_active' => true,
            'is_default' => true,
        ]);

        return compact('tenant', 'user', 'enseignant', 'cashbox');
    }
}
