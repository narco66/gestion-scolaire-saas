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

class ReceiptPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_pages_are_accessible_for_authorized_user(): void
    {
        ['user' => $user, 'facture' => $facture] = $this->makeFixture();

        $payment = app(PaymentService::class)->recordForInvoice($facture, [
            'montant' => 60000,
            'date_paiement' => '2026-02-22',
            'mode' => 'especes',
        ], $user);
        $receipt = $payment->receipt()->firstOrFail();

        $this->actingAs($user)
            ->get(route('recus.index'))
            ->assertOk()
            ->assertSee($receipt->receipt_number);

        $this->actingAs($user)
            ->get(route('recus.show', $receipt))
            ->assertOk()
            ->assertSee($receipt->receipt_number)
            ->assertSee((string) $receipt->verification_code);

        $this->actingAs($user)
            ->get(route('recus.imprimer', $receipt))
            ->assertOk();

        $this->get(route('recus.verify', $receipt->verification_code))
            ->assertOk()
            ->assertSee($receipt->receipt_number);
    }

    private function makeFixture(): array
    {
        $tenant = Tenant::create([
            'nom' => 'Ecole Recu',
            'domaine' => 'ecole-recu.local',
            'actif' => true,
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'admin.receipts@example.test',
        ]);

        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        $famille = Famille::create([
            'tenant_id' => $tenant->id,
            'nom' => 'Famille R',
            'responsable_1' => 'Parent R',
            'responsable_2' => null,
            'adresse' => 'Rue R',
            'code' => 'FAM-R1',
            'statut' => 'active',
            'telephone' => '12345',
            'email' => 'fam.r@example.test',
        ]);

        $classe = Classe::create([
            'tenant_id' => $tenant->id,
            'nom' => 'CM2 B',
            'cycle' => 'Primaire',
            'niveau' => 'CM2',
            'effectif' => 1,
            'professeur_principal_id' => null,
            'annee_scolaire' => '2025-2026',
        ]);

        $eleve = Eleve::create([
            'tenant_id' => $tenant->id,
            'matricule' => 'ELV-R-001',
            'nom' => 'Recep',
            'prenom' => 'Test',
            'sexe' => 'M',
            'date_naissance' => '2014-02-01',
            'lieu_naissance' => 'Ville',
            'adresse' => 'Rue',
            'telephone' => '6789',
            'email' => 'eleve.r@example.test',
            'photo' => null,
            'famille_id' => $famille->id,
            'classe_id' => $classe->id,
            'etat_dossier' => 'inscrit',
        ]);

        $facture = Facture::create([
            'numero' => 'FCT-R-001',
            'tenant_id' => $tenant->id,
            'eleve_id' => $eleve->id,
            'montant' => 60000,
            'date_emission' => '2026-02-01',
            'statut' => 'impayee',
            'description' => 'Scolarite',
            'echeance' => '2026-02-28',
            'remise' => 0,
        ]);

        return compact('tenant', 'user', 'famille', 'classe', 'eleve', 'facture');
    }
}

