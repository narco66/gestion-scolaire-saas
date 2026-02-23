<?php

namespace Tests\Feature\Finance;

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

class FinanceDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_dashboard_displays_class_and_student_aggregates(): void
    {
        ['tenant' => $tenant, 'user' => $user, 'classe' => $classe, 'eleves' => $eleves] = $this->makeFixture();

        $f1 = $this->makeFacture($tenant->id, $eleves[0]->id, 'FCT-D-1', 100000);
        $f2 = $this->makeFacture($tenant->id, $eleves[1]->id, 'FCT-D-2', 100000);
        $f3 = $this->makeFacture($tenant->id, $eleves[2]->id, 'FCT-D-3', 100000);
        $f4 = $this->makeFacture($tenant->id, $eleves[3]->id, 'FCT-D-4', 100000);

        $paymentService = app(PaymentService::class);
        $paymentService->recordForInvoice($f1, ['montant' => 40000, 'date_paiement' => '2026-02-22', 'mode' => 'especes'], $user); // partiel
        $paymentService->recordForInvoice($f2, ['montant' => 100000, 'date_paiement' => '2026-02-22', 'mode' => 'especes'], $user); // regle
        $paymentService->recordForInvoice($f3, ['montant' => 120000, 'date_paiement' => '2026-02-22', 'mode' => 'especes'], $user); // credit
        // f4 impaye

        $this->actingAs($user)
            ->get(route('finance.classes'))
            ->assertOk()
            ->assertSee('Dashboard financier par classe')
            ->assertSee('CM1 A')
            ->assertSee('400 000')
            ->assertSee('240 000')
            ->assertSee('160 000')
            ->assertSee('20 000')
            ->assertSee('Regle: 1', false)
            ->assertSee('Partiel: 1', false)
            ->assertSee('Impaye: 1', false)
            ->assertSee('Credit: 1', false);

        $this->actingAs($user)
            ->get(route('finance.classes.show', $classe))
            ->assertOk()
            ->assertSee('Situation financiere')
            ->assertSee('CM1 A')
            ->assertSee($eleves[0]->matricule)
            ->assertSee('en credit');

        $this->actingAs($user)
            ->get(route('finance.eleves.show', $eleves[2]))
            ->assertOk()
            ->assertSee('Situation financiere eleve')
            ->assertSee($eleves[2]->nom)
            ->assertSee('20 000')
            ->assertSee('Historique des transactions');
    }

    private function makeFixture(): array
    {
        $tenant = Tenant::create([
            'nom' => 'Ecole Dashboard',
            'domaine' => 'ecole-dashboard.local',
            'actif' => true,
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'dashboard-admin@example.test',
        ]);
        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        $famille = Famille::create([
            'tenant_id' => $tenant->id,
            'nom' => 'Famille Dashboard',
            'responsable_1' => 'Parent',
            'responsable_2' => null,
            'adresse' => 'Rue',
            'code' => 'FAM-DASH',
            'statut' => 'active',
            'telephone' => '000',
            'email' => 'fam.dashboard@example.test',
        ]);

        $classe = Classe::create([
            'tenant_id' => $tenant->id,
            'nom' => 'CM1 A',
            'cycle' => 'Primaire',
            'niveau' => 'CM1',
            'effectif' => 4,
            'professeur_principal_id' => null,
            'annee_scolaire' => '2025-2026',
        ]);

        $eleves = collect(range(1, 4))->map(function (int $i) use ($tenant, $famille, $classe) {
            return Eleve::create([
                'tenant_id' => $tenant->id,
                'matricule' => 'ELV-DASH-'.$i,
                'nom' => 'Nom'.$i,
                'prenom' => 'Prenom'.$i,
                'sexe' => $i % 2 ? 'M' : 'F',
                'date_naissance' => '2014-01-0'.$i,
                'lieu_naissance' => 'Ville',
                'adresse' => 'Rue',
                'telephone' => '111',
                'email' => "eleve{$i}@example.test",
                'photo' => null,
                'famille_id' => $famille->id,
                'classe_id' => $classe->id,
                'etat_dossier' => 'inscrit',
            ]);
        });

        return compact('tenant', 'user', 'famille', 'classe', 'eleves');
    }

    private function makeFacture(int $tenantId, int $eleveId, string $numero, float $montant): Facture
    {
        return Facture::create([
            'numero' => $numero,
            'tenant_id' => $tenantId,
            'eleve_id' => $eleveId,
            'montant' => $montant,
            'date_emission' => '2026-02-01',
            'statut' => 'impayee',
            'description' => 'Frais de scolarite',
            'echeance' => '2026-02-28',
            'remise' => 0,
        ]);
    }
}
