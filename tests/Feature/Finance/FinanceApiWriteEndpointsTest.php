<?php

namespace Tests\Feature\Finance;

use App\Models\Cashbox;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Facture;
use App\Models\Famille;
use App\Models\Paiement;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FinanceApiWriteEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_write_api_can_create_and_cancel_payment_expense_and_create_reminder(): void
    {
        ['tenant' => $tenant, 'user' => $user, 'eleve' => $eleve, 'facture' => $facture] = $this->makeFixture();

        $cashbox = Cashbox::create([
            'tenant_id' => $tenant->id,
            'code' => 'CAISSE-API-W',
            'name' => 'Caisse API Write',
            'currency' => 'XOF',
            'opening_balance' => 100000,
            'current_balance' => 100000,
            'is_active' => true,
            'is_default' => true,
        ]);

        $expenseCategory = ExpenseCategory::create([
            'tenant_id' => $tenant->id,
            'code' => 'DEP-API',
            'name' => 'Depenses API',
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $paymentCreate = $this->postJson('/api/finance/payments', [
            'facture_id' => $facture->id,
            'cashbox_id' => $cashbox->id,
            'montant' => 40000,
            'date_paiement' => '2026-02-22',
            'mode' => 'especes',
            'payer_name' => 'Parent API',
            'transaction_reference' => 'PAY-API-001',
        ]);

        $paymentCreate->assertCreated()
            ->assertJsonPath('data.facture_id', $facture->id)
            ->assertJsonPath('data.montant', '40000.00');

        $paiement = Paiement::query()->firstOrFail();
        $paiement->refresh();
        $this->assertDatabaseHas('receipts', [
            'paiement_id' => $paiement->id,
            'status' => 'VALIDE',
        ]);
        $this->assertDatabaseHas('cash_movements', [
            'paiement_id' => $paiement->id,
            'movement_type' => 'encaissement',
            'cashbox_id' => $cashbox->id,
            'amount' => '40000.00',
        ]);

        $this->postJson('/api/finance/payments/'.$paiement->id.'/cancel', [
            'cancellation_reason' => 'Erreur de saisie API',
        ])->assertOk()
            ->assertJsonPath('data.statut', 'annule');

        $paiement->refresh();
        $this->assertNotNull($paiement->cancelled_at);
        $this->assertDatabaseHas('receipts', [
            'paiement_id' => $paiement->id,
            'status' => 'ANNULE',
        ]);

        $expenseCreate = $this->postJson('/api/finance/expenses', [
            'expense_category_id' => $expenseCategory->id,
            'cashbox_id' => $cashbox->id,
            'expense_date' => '2026-02-23',
            'amount' => 5000,
            'currency' => 'XOF',
            'vendor_name' => 'Papeterie API Write',
            'payment_mode' => 'especes',
            'reference' => 'DEP-API-001',
            'description' => 'Test depense API',
        ]);

        $expenseCreate->assertCreated()
            ->assertJsonPath('data.vendor_name', 'Papeterie API Write')
            ->assertJsonPath('data.status', 'valide');

        $expense = Expense::query()->firstOrFail();
        $this->assertDatabaseHas('cash_movements', [
            'source_type' => Expense::class,
            'source_id' => $expense->id,
            'movement_type' => 'decaissement',
            'cashbox_id' => $cashbox->id,
            'amount' => '5000.00',
        ]);

        $this->postJson('/api/finance/expenses/'.$expense->id.'/cancel', [
            'cancellation_reason' => 'Annulation test API',
        ])->assertOk()
            ->assertJsonPath('data.status', 'annule');

        $this->assertDatabaseHas('cash_movements', [
            'source_type' => Expense::class,
            'source_id' => $expense->id,
            'movement_type' => 'encaissement',
            'cashbox_id' => $cashbox->id,
            'amount' => '5000.00',
        ]);

        $this->postJson('/api/finance/reminders/'.$eleve->id, [
            'channel' => 'manual',
            'recipient' => '241000000',
            'message' => 'Relance API write',
            'remaining_amount_snapshot' => 60000,
        ])->assertCreated()
            ->assertJsonPath('data.eleve_id', $eleve->id)
            ->assertJsonPath('data.channel', 'manual')
            ->assertJsonPath('data.status', 'sent');
    }

    private function makeFixture(): array
    {
        $tenant = Tenant::create(['nom' => 'Ecole API Write', 'domaine' => 'ecole-api-write.local', 'actif' => true]);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'email' => 'finance.api.write@example.test']);
        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        $famille = Famille::create([
            'tenant_id' => $tenant->id,
            'nom' => 'Famille API Write',
            'responsable_1' => 'Parent',
            'responsable_2' => null,
            'adresse' => 'Rue',
            'code' => 'FAM-API-W',
            'statut' => 'active',
            'telephone' => '241111111',
            'email' => 'fam.api.write@example.test',
        ]);

        $classe = Classe::create([
            'tenant_id' => $tenant->id,
            'nom' => '3e B',
            'cycle' => 'College',
            'niveau' => '3e',
            'effectif' => 1,
            'professeur_principal_id' => null,
            'annee_scolaire' => '2025-2026',
        ]);

        $eleve = Eleve::create([
            'tenant_id' => $tenant->id,
            'matricule' => 'ELV-API-W-1',
            'nom' => 'Write',
            'prenom' => 'Student',
            'sexe' => 'M',
            'date_naissance' => '2012-01-01',
            'lieu_naissance' => 'Ville',
            'adresse' => 'Rue',
            'telephone' => '241222222',
            'email' => 'eleve.api.write@example.test',
            'photo' => null,
            'famille_id' => $famille->id,
            'classe_id' => $classe->id,
            'etat_dossier' => 'inscrit',
        ]);

        $facture = Facture::create([
            'numero' => 'FCT-API-W-1',
            'tenant_id' => $tenant->id,
            'eleve_id' => $eleve->id,
            'montant' => 100000,
            'date_emission' => '2026-02-01',
            'statut' => 'impayee',
            'description' => 'Scolarite',
            'echeance' => '2026-02-28',
            'remise' => 0,
        ]);

        return compact('tenant', 'user', 'famille', 'classe', 'eleve', 'facture');
    }
}
