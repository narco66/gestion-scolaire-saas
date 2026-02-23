<?php

namespace Tests\Feature\Finance;

use App\Models\Cashbox;
use App\Models\Enseignant;
use App\Models\Payroll;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Finance\PayrollPayslipPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PayrollPayslipVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_verification_page_confirms_valid_payslip_code(): void
    {
        $payroll = $this->makePayroll();
        $service = app(PayrollPayslipPdfService::class);
        $verification = $service->getVerificationPayload($payroll);

        $this->get(route('payrolls.verify', [
            'number' => $payroll->number,
            'code' => $verification['code'],
        ]))
            ->assertOk()
            ->assertSee('Bulletin de paie authentifie', false)
            ->assertSee($payroll->number, false)
            ->assertSee($verification['code'], false);
    }

    public function test_public_verification_page_rejects_invalid_code(): void
    {
        $payroll = $this->makePayroll(number: 'PAY-2026-T1-000099');

        $this->get(route('payrolls.verify', [
            'number' => $payroll->number,
            'code' => 'INVALID000000',
        ]))
            ->assertOk()
            ->assertSee('Code de verification invalide', false)
            ->assertSee($payroll->number, false);
    }

    public function test_public_verification_page_handles_unknown_payslip_number(): void
    {
        $this->get(route('payrolls.verify', [
            'number' => 'PAY-2099-T1-999999',
            'code' => 'ABCDEF123456',
        ]))
            ->assertOk()
            ->assertSee('Bulletin introuvable', false);
    }

    private function makePayroll(?string $number = null): Payroll
    {
        ['user' => $user, 'enseignant' => $enseignant] = $this->fixture();

        return Payroll::create([
            'tenant_id' => $user->tenant_id,
            'enseignant_id' => $enseignant->id,
            'period_year' => 2026,
            'period_month' => 7,
            'number' => $number ?? 'PAY-2026-T1-000010',
            'base_salary' => 100000,
            'overtime_hours' => 0,
            'overtime_amount' => 0,
            'bonuses_amount' => 5000,
            'deductions_amount' => 2000,
            'advances_deducted_amount' => 3000,
            'gross_amount' => 105000,
            'net_amount' => 100000,
            'paid_amount' => 0,
            'remaining_amount' => 100000,
            'status' => 'validated',
            'created_by_user_id' => $user->id,
            'validated_by_user_id' => $user->id,
            'validated_at' => now(),
            'meta' => [],
        ]);
    }

    private function fixture(): array
    {
        $tenant = Tenant::create([
            'nom' => 'Ecole Verification Paie',
            'domaine' => 'ecole-verif-paie.local',
            'actif' => true,
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'rh-verify@example.test',
        ]);
        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        $enseignantId = DB::table('enseignants')->insertGetId([
            'tenant_id' => $tenant->id,
            'nom' => 'Sow',
            'prenom' => 'Aminata',
            'sexe' => 'F',
            'telephone' => '000000000',
            'email' => 'aminata.sow@example.test',
            'matiere' => 'Histoire',
            'statut' => 'permanent',
            'qualification' => 'Master',
            'specialisation' => 'Histoire',
            'utilisateur_id' => null,
            'heures_sup' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $enseignant = Enseignant::query()->findOrFail($enseignantId);

        Cashbox::create([
            'tenant_id' => $tenant->id,
            'code' => 'CAISSE-VERIF',
            'name' => 'Caisse Verification',
            'currency' => 'XOF',
            'opening_balance' => 100000,
            'current_balance' => 100000,
            'is_active' => true,
            'is_default' => true,
        ]);

        return compact('tenant', 'user', 'enseignant');
    }
}

