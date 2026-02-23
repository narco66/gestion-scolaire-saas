<?php

namespace Tests\Feature\Finance;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Facture;
use App\Models\Famille;
use App\Models\Paiement;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Finance\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaymentCancellationReversalTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancel_payment_creates_reversal_and_marks_receipt_cancelled(): void
    {
        ['tenant' => $tenant, 'user' => $user, 'facture' => $facture] = $this->makeFixture();

        $payment = app(PaymentService::class)->recordForInvoice($facture, [
            'montant' => 120000,
            'date_paiement' => '2026-02-22',
            'mode' => 'especes',
            'payer_name' => 'Parent Test',
        ], $user);

        $receipt = $payment->receipt()->firstOrFail();

        $this->actingAs($user)
            ->post(route('paiements.cancel', $payment), [
                'cancellation_reason' => 'Erreur de saisie caisse',
            ])
            ->assertRedirect(route('paiements.show', $payment));

        $payment->refresh();
        $facture->refresh();
        $receipt->refresh();

        $this->assertNotNull($payment->cancelled_at);
        $this->assertSame('annule', $payment->statut);
        $this->assertSame('ANNULE', $receipt->status);
        $this->assertSame('Erreur de saisie caisse', $receipt->cancellation_reason);

        $reversal = Paiement::query()->where('reversal_payment_id', $payment->id)->first();
        $this->assertNotNull($reversal);
        $this->assertEquals(-120000, (float) $reversal->montant);

        $this->assertDatabaseHas('payment_allocations', [
            'paiement_id' => $reversal->id,
            'allocation_type' => 'reversal',
            'amount' => '-100000.00',
        ]);

        $this->assertDatabaseHas('student_credits', [
            'paiement_id' => $reversal->id,
            'direction' => 'debit',
            'amount' => '20000.00',
        ]);

        $this->assertSame('impayee', $facture->statut);
        $this->assertEquals(0.0, (float) $facture->fresh()->allocated_amount);

        $this->assertDatabaseHas('ledger_entries', [
            'entry_type' => 'reversal',
            'paiement_id' => $reversal->id,
        ]);
    }

    private function makeFixture(): array
    {
        $tenant = Tenant::create(['nom' => 'Ecole Cancel', 'domaine' => 'ecole-cancel.local', 'actif' => true]);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'email' => 'cancel@example.test']);
        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        $famille = Famille::create([
            'tenant_id' => $tenant->id,
            'nom' => 'Famille Cancel',
            'responsable_1' => 'Parent',
            'responsable_2' => null,
            'adresse' => 'Rue',
            'code' => 'FAM-CAN',
            'statut' => 'active',
            'telephone' => '000',
            'email' => 'fam.cancel@example.test',
        ]);

        $classe = Classe::create([
            'tenant_id' => $tenant->id,
            'nom' => '6e C',
            'cycle' => 'College',
            'niveau' => '6e',
            'effectif' => 1,
            'professeur_principal_id' => null,
            'annee_scolaire' => '2025-2026',
        ]);

        $eleve = Eleve::create([
            'tenant_id' => $tenant->id,
            'matricule' => 'ELV-CAN-1',
            'nom' => 'Cancel',
            'prenom' => 'Student',
            'sexe' => 'M',
            'date_naissance' => '2014-03-03',
            'lieu_naissance' => 'Ville',
            'adresse' => 'Rue',
            'telephone' => '111',
            'email' => 'eleve.cancel@example.test',
            'photo' => null,
            'famille_id' => $famille->id,
            'classe_id' => $classe->id,
            'etat_dossier' => 'inscrit',
        ]);

        $facture = Facture::create([
            'numero' => 'FCT-CAN-1',
            'tenant_id' => $tenant->id,
            'eleve_id' => $eleve->id,
            'montant' => 100000,
            'date_emission' => '2026-02-01',
            'statut' => 'impayee',
            'description' => 'Scolarite',
            'echeance' => '2026-02-28',
            'remise' => 0,
        ]);

        return compact('tenant', 'user', 'classe', 'eleve', 'facture');
    }
}

