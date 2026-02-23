<?php

namespace Tests\Feature\Finance;

use App\Models\Cashbox;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Facture;
use App\Models\Famille;
use App\Models\FinancialPeriod;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FinancialPeriodClosureTest extends TestCase
{
    use RefreshDatabase;

    public function test_closed_financial_period_blocks_payment_without_admin_override_and_allows_with_audit(): void
    {
        ['tenant' => $tenant, 'user' => $user, 'facture' => $facture] = $this->makeFixture();

        $cashbox = Cashbox::create([
            'tenant_id' => $tenant->id,
            'code' => 'CAISSE-LOCK',
            'name' => 'Caisse verrou',
            'currency' => 'XOF',
            'opening_balance' => 0,
            'current_balance' => 0,
            'is_active' => true,
            'is_default' => true,
        ]);

        Sanctum::actingAs($user);

        $createPeriod = $this->postJson('/api/finance/periods', [
            'name' => 'Cloture fevrier 2026',
            'scope' => 'payments',
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-28',
            'status' => 'closed',
            'allow_admin_override' => true,
            'closure_reason' => 'Cloture mensuelle',
        ]);

        $createPeriod->assertCreated()
            ->assertJsonPath('data.status', 'closed')
            ->assertJsonPath('data.scope', 'payments');

        $period = FinancialPeriod::query()->firstOrFail();
        $this->assertSame('closed', $period->status);

        $this->postJson('/api/finance/payments', [
            'facture_id' => $facture->id,
            'cashbox_id' => $cashbox->id,
            'montant' => 10000,
            'date_paiement' => '2026-02-22',
            'mode' => 'especes',
        ])->assertStatus(422)
            ->assertJsonFragment(['message' => 'Periode financiere cloturee (Cloture fevrier 2026) pour payments au 2026-02-22. Override admin requis.']);

        $this->assertDatabaseCount('paiements', 0);

        $overrideResponse = $this->postJson('/api/finance/payments', [
            'facture_id' => $facture->id,
            'cashbox_id' => $cashbox->id,
            'montant' => 10000,
            'date_paiement' => '2026-02-22',
            'mode' => 'especes',
            'override_closed_period' => true,
            'override_reason' => 'Encaissement tardif autorise par admin',
        ]);

        $overrideResponse->assertCreated()
            ->assertJsonPath('data.montant', '10000.00');

        $this->assertDatabaseHas('paiements', [
            'facture_id' => $facture->id,
            'montant' => '10000.00',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'event' => 'financial_period.override',
            'auditable_type' => \App\Models\FinancialPeriod::class,
            'auditable_id' => $period->id,
        ]);
    }

    private function makeFixture(): array
    {
        $tenant = Tenant::create(['nom' => 'Ecole Lock', 'domaine' => 'ecole-lock.local', 'actif' => true]);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'email' => 'lock@example.test']);
        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        $famille = Famille::create([
            'tenant_id' => $tenant->id,
            'nom' => 'Famille Lock',
            'responsable_1' => 'Parent',
            'responsable_2' => null,
            'adresse' => 'Rue',
            'code' => 'FAM-LCK',
            'statut' => 'active',
            'telephone' => '000',
            'email' => 'fam.lock@example.test',
        ]);

        $classe = Classe::create([
            'tenant_id' => $tenant->id,
            'nom' => '5e A',
            'cycle' => 'College',
            'niveau' => '5e',
            'effectif' => 1,
            'professeur_principal_id' => null,
            'annee_scolaire' => '2025-2026',
        ]);

        $eleve = Eleve::create([
            'tenant_id' => $tenant->id,
            'matricule' => 'ELV-LCK-1',
            'nom' => 'Lock',
            'prenom' => 'Student',
            'sexe' => 'M',
            'date_naissance' => '2012-02-02',
            'lieu_naissance' => 'Ville',
            'adresse' => 'Rue',
            'telephone' => '111',
            'email' => 'eleve.lock@example.test',
            'photo' => null,
            'famille_id' => $famille->id,
            'classe_id' => $classe->id,
            'etat_dossier' => 'inscrit',
        ]);

        $facture = Facture::create([
            'numero' => 'FCT-LCK-1',
            'tenant_id' => $tenant->id,
            'eleve_id' => $eleve->id,
            'montant' => 50000,
            'date_emission' => '2026-02-01',
            'statut' => 'impayee',
            'description' => 'Scolarite',
            'echeance' => '2026-02-28',
            'remise' => 0,
        ]);

        return compact('tenant', 'user', 'famille', 'classe', 'eleve', 'facture');
    }
}
