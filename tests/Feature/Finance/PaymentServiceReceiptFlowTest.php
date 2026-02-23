<?php

namespace Tests\Feature\Finance;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Facture;
use App\Models\Famille;
use App\Models\Receipt;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Finance\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentServiceReceiptFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_payment_creates_allocation_and_receipt_without_credit(): void
    {
        ['user' => $user, 'facture' => $facture] = $this->makeFinancialFixture(100000);

        $payment = app(PaymentService::class)->recordForInvoice($facture, [
            'montant' => 40000,
            'date_paiement' => '2026-02-22',
            'mode' => 'especes',
            'payer_name' => 'Parent Test',
        ], $user);

        $payment->refresh();
        $facture->refresh();

        $this->assertDatabaseHas('payment_allocations', [
            'paiement_id' => $payment->id,
            'facture_id' => $facture->id,
            'amount' => '40000.00',
        ]);
        $this->assertDatabaseCount('student_credits', 0);
        $this->assertNotNull($payment->receipt);
        $this->assertSame('partielle', $facture->statut);
        $this->assertSame('VALIDE', $payment->receipt->status);
    }

    public function test_total_payment_marks_invoice_paid_and_generates_receipt(): void
    {
        ['user' => $user, 'facture' => $facture] = $this->makeFinancialFixture(75000);

        $payment = app(PaymentService::class)->recordForInvoice($facture, [
            'montant' => 75000,
            'date_paiement' => '2026-02-22',
            'mode' => 'mobile_money',
            'transaction_reference' => 'MM-REF-001',
        ], $user);

        $facture->refresh();
        $receipt = Receipt::query()->where('paiement_id', $payment->id)->first();

        $this->assertSame('payee', $facture->statut);
        $this->assertNotNull($receipt);
        $this->assertSame('REC-2026-000001', $receipt->receipt_number);
        $this->assertSame('MM-REF-001', $receipt->payment_reference);
        $this->assertEquals(75000, (float) $receipt->allocated_amount);
        $this->assertEquals(0, (float) $receipt->credit_amount);
    }

    public function test_excess_payment_creates_student_credit_and_receipt_details(): void
    {
        ['user' => $user, 'facture' => $facture, 'eleve' => $eleve] = $this->makeFinancialFixture(50000);

        $payment = app(PaymentService::class)->recordForInvoice($facture, [
            'montant' => 70000,
            'date_paiement' => '2026-02-22',
            'mode' => 'virement',
            'transaction_reference' => 'VIR-009',
            'credit_assignment_mode' => 'unassigned',
        ], $user);

        $payment->load('receipt', 'creditEntries');
        $facture->refresh();

        $this->assertSame('payee', $facture->statut);
        $this->assertDatabaseHas('student_credits', [
            'eleve_id' => $eleve->id,
            'paiement_id' => $payment->id,
            'direction' => 'credit',
            'amount' => '20000.00',
        ]);

        $this->assertNotNull($payment->receipt);
        $this->assertEquals(50000, (float) $payment->receipt->allocated_amount);
        $this->assertEquals(20000, (float) $payment->receipt->credit_amount);
        $this->assertNotEmpty($payment->receipt->verification_code);
        $this->assertNotEmpty($payment->receipt->hash);
    }

    private function makeFinancialFixture(float $factureMontant): array
    {
        $tenant = Tenant::create([
            'nom' => 'Ecole Test',
            'domaine' => 'ecole-test.local',
            'actif' => true,
        ]);

        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        $famille = Famille::create([
            'tenant_id' => $tenant->id,
            'nom' => 'Famille Test',
            'responsable_1' => 'Parent Test',
            'responsable_2' => null,
            'adresse' => 'Rue 1',
            'code' => 'FAM-001',
            'statut' => 'active',
            'telephone' => '000000000',
            'email' => 'parent@example.test',
        ]);

        $classe = Classe::create([
            'tenant_id' => $tenant->id,
            'nom' => 'CM1 A',
            'cycle' => 'Primaire',
            'niveau' => 'CM1',
            'effectif' => 1,
            'professeur_principal_id' => null,
            'annee_scolaire' => '2025-2026',
        ]);

        $eleve = Eleve::create([
            'tenant_id' => $tenant->id,
            'matricule' => 'ELV-0001',
            'nom' => 'Doe',
            'prenom' => 'Jane',
            'sexe' => 'F',
            'date_naissance' => '2015-01-01',
            'lieu_naissance' => 'Ville',
            'adresse' => 'Rue 2',
            'telephone' => '111111111',
            'email' => 'eleve@example.test',
            'photo' => null,
            'famille_id' => $famille->id,
            'classe_id' => $classe->id,
            'etat_dossier' => 'inscrit',
        ]);

        $facture = Facture::create([
            'numero' => 'FCT-TEST-001',
            'tenant_id' => $tenant->id,
            'eleve_id' => $eleve->id,
            'montant' => $factureMontant,
            'date_emission' => '2026-02-01',
            'statut' => 'impayee',
            'description' => 'Frais de scolarite',
            'echeance' => '2026-02-28',
            'remise' => 0,
        ]);

        return compact('tenant', 'user', 'famille', 'classe', 'eleve', 'facture');
    }
}

