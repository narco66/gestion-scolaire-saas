<?php

namespace Tests\Feature\Finance;

use App\Models\Cashbox;
use App\Models\Enseignant;
use App\Models\Payroll;
use App\Models\Tenant;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PayrollPayslipPdfTemplateSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_payroll_print_route_uses_new_a4_payslip_template(): void
    {
        ['user' => $user, 'enseignant' => $enseignant] = $this->fixture();

        $payroll = Payroll::create([
            'tenant_id' => $user->tenant_id,
            'enseignant_id' => $enseignant->id,
            'period_year' => 2026,
            'period_month' => 4,
            'number' => 'PAY-2026-T1-000001',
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
        ]);

        Pdf::shouldReceive('loadView')
            ->once()
            ->withArgs(function (string $view, array $data) use ($payroll) {
                return $view === 'pdf.payslip_a4'
                    && isset($data['payroll'])
                    && (int) $data['payroll']->id === (int) $payroll->id
                    && isset($data['totals']['net']);
            })
            ->andReturnSelf();

        Pdf::shouldReceive('setPaper')
            ->once()
            ->with('a4', 'portrait')
            ->andReturnSelf();

        Pdf::shouldReceive('download')
            ->once()
            ->andReturn(response('PDF', 200, ['Content-Type' => 'application/pdf']));

        $this->actingAs($user)
            ->get(route('payrolls.print', $payroll))
            ->assertOk();
    }

    public function test_user_without_payroll_permission_cannot_download_another_payslip(): void
    {
        ['tenant' => $tenant, 'enseignant' => $enseignant] = $this->fixture();

        $unauthorized = User::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'teacher-no-payroll@example.test',
        ]);

        $payroll = Payroll::create([
            'tenant_id' => $tenant->id,
            'enseignant_id' => $enseignant->id,
            'period_year' => 2026,
            'period_month' => 5,
            'number' => 'PAY-2026-T1-000002',
            'base_salary' => 80000,
            'overtime_hours' => 0,
            'overtime_amount' => 0,
            'bonuses_amount' => 0,
            'deductions_amount' => 0,
            'advances_deducted_amount' => 0,
            'gross_amount' => 80000,
            'net_amount' => 80000,
            'paid_amount' => 0,
            'remaining_amount' => 80000,
            'status' => 'validated',
        ]);

        $response = $this->actingAs($unauthorized)->get(route('payrolls.print', $payroll));
        $this->assertContains($response->getStatusCode(), [302, 403]);
    }

    public function test_payroll_pdf_can_be_archived_and_checksum_saved_in_meta_when_feature_enabled(): void
    {
        config()->set('features.payroll_store_pdfs', true);
        Storage::fake('public');

        ['user' => $user, 'enseignant' => $enseignant] = $this->fixture();

        $payroll = Payroll::create([
            'tenant_id' => $user->tenant_id,
            'enseignant_id' => $enseignant->id,
            'period_year' => 2026,
            'period_month' => 6,
            'number' => 'PAY-2026-T1-000003',
            'base_salary' => 90000,
            'overtime_hours' => 0,
            'overtime_amount' => 0,
            'bonuses_amount' => 0,
            'deductions_amount' => 0,
            'advances_deducted_amount' => 0,
            'gross_amount' => 90000,
            'net_amount' => 90000,
            'paid_amount' => 0,
            'remaining_amount' => 90000,
            'status' => 'validated',
            'meta' => [],
        ]);

        $binary = '%PDF-1.4 FAKE PAYSLIP';

        Pdf::shouldReceive('loadView')->once()->andReturnSelf();
        Pdf::shouldReceive('setPaper')->once()->andReturnSelf();
        Pdf::shouldReceive('output')->once()->andReturn($binary);

        $response = $this->actingAs($user)->get(route('payrolls.print', $payroll));
        $response->assertOk();

        $payroll->refresh();
        $this->assertIsArray($payroll->meta);
        $this->assertArrayHasKey('pdf_path', $payroll->meta);
        $this->assertArrayHasKey('pdf_checksum', $payroll->meta);
        $this->assertSame(hash('sha256', $binary), $payroll->meta['pdf_checksum']);
        Storage::disk('public')->assertExists($payroll->meta['pdf_path']);
    }

    public function test_inconsistent_legacy_payroll_totals_do_not_block_pdf_generation(): void
    {
        ['user' => $user, 'enseignant' => $enseignant] = $this->fixture();

        $payroll = Payroll::create([
            'tenant_id' => $user->tenant_id,
            'enseignant_id' => $enseignant->id,
            'period_year' => 2026,
            'period_month' => 7,
            'number' => 'PAY-2026-T1-000004',
            'base_salary' => 160116,
            'overtime_hours' => 0,
            'overtime_amount' => 0,
            'bonuses_amount' => 0,
            'deductions_amount' => 0,
            'advances_deducted_amount' => 4500,
            'gross_amount' => 160116,
            'net_amount' => 160116, // legacy incoherent with advance deduction
            'paid_amount' => 0,
            'remaining_amount' => 160116,
            'status' => 'validated',
            'meta' => [],
        ]);

        Pdf::shouldReceive('loadView')->once()->withArgs(function (string $view, array $data) use ($payroll) {
            return $view === 'pdf.payslip_a4'
                && (int) ($data['payroll']->id ?? 0) === (int) $payroll->id;
        })->andReturnSelf();
        Pdf::shouldReceive('setPaper')->once()->andReturnSelf();
        Pdf::shouldReceive('download')->once()->andReturn(response('PDF', 200, ['Content-Type' => 'application/pdf']));

        $this->actingAs($user)
            ->get(route('payrolls.print', $payroll))
            ->assertOk();
    }

    private function fixture(): array
    {
        $tenant = Tenant::create([
            'nom' => 'Ecole PDF Paie',
            'domaine' => 'ecole-paie-pdf.local',
            'actif' => true,
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'rh@example.test',
        ]);
        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        // Compatible schema legacy enseignants (email non nullable)
        $enseignantId = DB::table('enseignants')->insertGetId([
            'tenant_id' => $tenant->id,
            'nom' => 'Diop',
            'prenom' => 'Fatou',
            'sexe' => 'F',
            'telephone' => '000000000',
            'email' => 'fatou.diop@example.test',
            'matiere' => 'Francais',
            'statut' => 'permanent',
            'qualification' => 'Master',
            'specialisation' => 'Lettres',
            'utilisateur_id' => null,
            'heures_sup' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $enseignant = Enseignant::query()->findOrFail($enseignantId);

        Cashbox::create([
            'tenant_id' => $tenant->id,
            'code' => 'CAISSE-RH',
            'name' => 'Caisse RH',
            'currency' => 'XOF',
            'opening_balance' => 100000,
            'current_balance' => 100000,
            'is_active' => true,
            'is_default' => true,
        ]);

        return compact('tenant', 'user', 'enseignant');
    }
}
