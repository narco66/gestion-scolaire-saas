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

class StudentFinancialStatePdfExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_exports_student_financial_state_pdf(): void
    {
        ['user' => $user, 'eleve' => $eleve, 'facture' => $facture] = $this->makeFixture();

        app(PaymentService::class)->recordForInvoice($facture, [
            'montant' => 45000,
            'date_paiement' => '2026-02-22',
            'mode' => 'especes',
        ], $user);

        $response = $this->actingAs($user)
            ->get(route('finance.eleves.export-pdf', $eleve));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertHeader('content-disposition');
    }

    private function makeFixture(): array
    {
        $tenant = Tenant::create([
            'nom' => 'Ecole PDF',
            'domaine' => 'ecole-pdf.local',
            'actif' => true,
        ]);
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'pdf@example.test',
        ]);
        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        $famille = Famille::create([
            'tenant_id' => $tenant->id,
            'nom' => 'Famille PDF',
            'responsable_1' => 'Parent PDF',
            'responsable_2' => null,
            'adresse' => 'Rue',
            'code' => 'FAM-PDF',
            'statut' => 'active',
            'telephone' => '111',
            'email' => 'fam.pdf@example.test',
        ]);

        $classe = Classe::create([
            'tenant_id' => $tenant->id,
            'nom' => 'CM2 A',
            'cycle' => 'Primaire',
            'niveau' => 'CM2',
            'effectif' => 1,
            'professeur_principal_id' => null,
            'annee_scolaire' => '2025-2026',
        ]);

        $eleve = Eleve::create([
            'tenant_id' => $tenant->id,
            'matricule' => 'ELV-PDF-1',
            'nom' => 'Pdf',
            'prenom' => 'Student',
            'sexe' => 'F',
            'date_naissance' => '2014-06-01',
            'lieu_naissance' => 'Ville',
            'adresse' => 'Rue',
            'telephone' => '222',
            'email' => 'eleve.pdf@example.test',
            'photo' => null,
            'famille_id' => $famille->id,
            'classe_id' => $classe->id,
            'etat_dossier' => 'inscrit',
        ]);

        $facture = Facture::create([
            'numero' => 'FCT-PDF-1',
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

