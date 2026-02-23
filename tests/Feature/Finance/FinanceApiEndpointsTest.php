<?php

namespace Tests\Feature\Finance;

use App\Models\Cashbox;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\ExpenseCategory;
use App\Models\Facture;
use App\Models\Famille;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Finance\ExpenseService;
use App\Services\Finance\PaymentReminderService;
use App\Services\Finance\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FinanceApiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_api_endpoints_return_json_data(): void
    {
        ['tenant' => $tenant, 'user' => $user, 'eleve' => $eleve, 'classe' => $classe, 'facture' => $facture] = $this->makeFixture();

        $cashbox = Cashbox::create([
            'tenant_id' => $tenant->id,
            'code' => 'CAISSE-API',
            'name' => 'Caisse API',
            'currency' => 'XOF',
            'opening_balance' => 50000,
            'current_balance' => 50000,
            'is_active' => true,
            'is_default' => true,
        ]);

        $payment = app(PaymentService::class)->recordForInvoice($facture, [
            'montant' => 30000,
            'date_paiement' => '2026-02-22',
            'mode' => 'especes',
        ], $user);

        $expenseCategory = ExpenseCategory::create([
            'tenant_id' => $tenant->id,
            'code' => 'FOURN',
            'name' => 'Fournitures',
            'is_active' => true,
        ]);

        app(ExpenseService::class)->create([
            'expense_category_id' => $expenseCategory->id,
            'cashbox_id' => $cashbox->id,
            'expense_date' => '2026-02-22',
            'amount' => 5000,
            'currency' => 'XOF',
            'vendor_name' => 'Papeterie API',
            'payment_mode' => 'especes',
            'description' => 'Achat stylos',
        ], $user);

        app(PaymentReminderService::class)->createManualReminder($eleve->loadMissing('famille'), [
            'channel' => 'manual',
            'message' => 'Relance test API',
            'remaining_amount_snapshot' => 70000,
        ], $user);

        Sanctum::actingAs($user);

        $this->getJson('/api/finance/classes')
            ->assertOk()
            ->assertJsonPath('data.0.classe.id', $classe->id);

        $this->getJson('/api/finance/classes/'.$classe->id)
            ->assertOk()
            ->assertJsonPath('data.classe.id', $classe->id);

        $this->getJson('/api/finance/eleves/'.$eleve->id)
            ->assertOk()
            ->assertJsonPath('data.eleve.id', $eleve->id);

        $this->getJson('/api/finance/receipts')
            ->assertOk()
            ->assertJsonFragment(['receipt_number' => $payment->receipt()->first()->receipt_number]);

        $this->getJson('/api/finance/cash-movements')
            ->assertOk()
            ->assertJsonFragment(['movement_type' => 'encaissement'])
            ->assertJsonFragment(['movement_type' => 'decaissement']);

        $this->getJson('/api/finance/reminders')
            ->assertOk()
            ->assertJsonFragment(['channel' => 'manual']);

        $this->getJson('/api/finance/expenses')
            ->assertOk()
            ->assertJsonFragment(['vendor_name' => 'Papeterie API']);
    }

    private function makeFixture(): array
    {
        $tenant = Tenant::create(['nom' => 'Ecole API', 'domaine' => 'ecole-api.local', 'actif' => true]);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'email' => 'finance.api@example.test']);
        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        $famille = Famille::create([
            'tenant_id' => $tenant->id,
            'nom' => 'Fam API',
            'responsable_1' => 'Parent',
            'responsable_2' => null,
            'adresse' => 'Rue',
            'code' => 'FAM-API',
            'statut' => 'active',
            'telephone' => '123',
            'email' => 'fam.api@example.test',
        ]);
        $classe = Classe::create([
            'tenant_id' => $tenant->id,
            'nom' => '4e A',
            'cycle' => 'College',
            'niveau' => '4e',
            'effectif' => 1,
            'professeur_principal_id' => null,
            'annee_scolaire' => '2025-2026',
        ]);
        $eleve = Eleve::create([
            'tenant_id' => $tenant->id,
            'matricule' => 'ELV-API-1',
            'nom' => 'Api',
            'prenom' => 'Student',
            'sexe' => 'M',
            'date_naissance' => '2013-01-01',
            'lieu_naissance' => 'Ville',
            'adresse' => 'Rue',
            'telephone' => '123',
            'email' => 'eleve.api@example.test',
            'photo' => null,
            'famille_id' => $famille->id,
            'classe_id' => $classe->id,
            'etat_dossier' => 'inscrit',
        ]);
        $facture = Facture::create([
            'numero' => 'FCT-API-1',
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

