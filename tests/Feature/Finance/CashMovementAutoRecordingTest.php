<?php

namespace Tests\Feature\Finance;

use App\Models\Cashbox;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Facture;
use App\Models\Famille;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Finance\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CashMovementAutoRecordingTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_movements_are_recorded_on_payment_and_reversal(): void
    {
        ['user' => $user, 'facture' => $facture, 'tenant' => $tenant] = $this->makeFixture();

        $cashbox = Cashbox::create([
            'tenant_id' => $tenant->id,
            'code' => 'CAISSE-01',
            'name' => 'Caisse principale',
            'currency' => 'XOF',
            'opening_balance' => 10000,
            'current_balance' => 10000,
            'is_active' => true,
            'is_default' => true,
        ]);

        $paymentService = app(PaymentService::class);
        $payment = $paymentService->recordForInvoice($facture, [
            'montant' => 50000,
            'date_paiement' => '2026-02-22',
            'mode' => 'especes',
        ], $user);

        $payment->refresh();
        $cashbox->refresh();

        $this->assertSame($cashbox->id, $payment->cashbox_id);
        $this->assertDatabaseHas('cash_movements', [
            'paiement_id' => $payment->id,
            'movement_type' => 'encaissement',
            'cashbox_id' => $cashbox->id,
            'amount' => '50000.00',
        ]);
        $this->assertEquals(60000, (float) $cashbox->current_balance);

        $paymentService->cancelPayment($payment, 'Test annulation caisse', $user);
        $cashbox->refresh();

        $reversal = \App\Models\Paiement::query()->where('reversal_payment_id', $payment->id)->firstOrFail();

        $this->assertDatabaseHas('cash_movements', [
            'paiement_id' => $reversal->id,
            'movement_type' => 'decaissement',
            'cashbox_id' => $cashbox->id,
            'amount' => '50000.00',
        ]);
        $this->assertEquals(10000, (float) $cashbox->current_balance);
    }

    private function makeFixture(): array
    {
        $tenant = Tenant::create(['nom' => 'Ecole Caisse', 'domaine' => 'ecole-caisse.local', 'actif' => true]);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'email' => 'caisse@example.test']);
        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        $famille = Famille::create([
            'tenant_id' => $tenant->id,
            'nom' => 'Famille',
            'responsable_1' => 'Parent',
            'responsable_2' => null,
            'adresse' => 'Rue',
            'code' => 'FAM-CSH',
            'statut' => 'active',
            'telephone' => '000',
            'email' => 'fam.csh@example.test',
        ]);
        $classe = Classe::create([
            'tenant_id' => $tenant->id,
            'nom' => 'CM1 B',
            'cycle' => 'Primaire',
            'niveau' => 'CM1',
            'effectif' => 1,
            'professeur_principal_id' => null,
            'annee_scolaire' => '2025-2026',
        ]);
        $eleve = Eleve::create([
            'tenant_id' => $tenant->id,
            'matricule' => 'ELV-CSH-1',
            'nom' => 'Cash',
            'prenom' => 'Student',
            'sexe' => 'M',
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Ville',
            'adresse' => 'Rue',
            'telephone' => '111',
            'email' => 'eleve.csh@example.test',
            'photo' => null,
            'famille_id' => $famille->id,
            'classe_id' => $classe->id,
            'etat_dossier' => 'inscrit',
        ]);
        $facture = Facture::create([
            'numero' => 'FCT-CSH-1',
            'tenant_id' => $tenant->id,
            'eleve_id' => $eleve->id,
            'montant' => 50000,
            'date_emission' => '2026-02-01',
            'statut' => 'impayee',
            'description' => 'Scolarite',
            'echeance' => '2026-02-28',
            'remise' => 0,
        ]);

        return compact('tenant', 'user', 'facture');
    }
}

