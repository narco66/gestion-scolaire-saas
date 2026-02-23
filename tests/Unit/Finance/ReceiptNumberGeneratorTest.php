<?php

namespace Tests\Unit\Finance;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Facture;
use App\Models\Famille;
use App\Models\Paiement;
use App\Models\Receipt;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Finance\ReceiptNumberGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptNumberGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_generates_next_sequence_per_tenant_and_year(): void
    {
        $tenant = Tenant::create(['nom' => 'T1', 'domaine' => 't1.local', 'actif' => true]);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        $famille = Famille::create([
            'tenant_id' => $tenant->id,
            'nom' => 'Famille',
            'responsable_1' => 'Parent',
            'responsable_2' => null,
            'adresse' => 'Adresse',
            'code' => 'FAM-UT',
            'statut' => 'active',
            'telephone' => '0000',
            'email' => 'f@u.test',
        ]);
        $classe = Classe::create([
            'tenant_id' => $tenant->id,
            'nom' => '6e A',
            'cycle' => 'College',
            'niveau' => '6e',
            'effectif' => 1,
            'professeur_principal_id' => null,
            'annee_scolaire' => '2025-2026',
        ]);
        $eleve = Eleve::create([
            'tenant_id' => $tenant->id,
            'matricule' => 'ELV-UT-1',
            'nom' => 'Nom',
            'prenom' => 'Prenom',
            'sexe' => 'M',
            'date_naissance' => '2014-01-01',
            'lieu_naissance' => 'Ville',
            'adresse' => 'Adresse',
            'telephone' => '111',
            'email' => 'e@u.test',
            'photo' => null,
            'famille_id' => $famille->id,
            'classe_id' => $classe->id,
            'etat_dossier' => 'inscrit',
        ]);
        $facture = Facture::create([
            'numero' => 'FCT-UT-1',
            'tenant_id' => $tenant->id,
            'eleve_id' => $eleve->id,
            'montant' => 1000,
            'date_emission' => '2026-01-01',
            'statut' => 'impayee',
            'description' => 'Test',
            'echeance' => '2026-01-31',
            'remise' => 0,
        ]);
        $paiement = Paiement::create([
            'tenant_id' => $tenant->id,
            'facture_id' => $facture->id,
            'received_by_user_id' => $user->id,
            'montant' => 1000,
            'date_paiement' => '2026-01-10',
            'mode' => 'especes',
            'statut' => 'valide',
        ]);

        Receipt::create([
            'tenant_id' => $tenant->id,
            'paiement_id' => $paiement->id,
            'eleve_id' => $eleve->id,
            'facture_id' => $facture->id,
            'issued_by_user_id' => $user->id,
            'receipt_number' => 'REC-2026-000001',
            'fiscal_year' => 2026,
            'sequence' => 1,
            'issued_at' => now(),
            'status' => 'VALIDE',
            'amount_paid' => 1000,
            'allocated_amount' => 1000,
            'credit_amount' => 0,
            'remaining_balance_after' => 0,
            'verification_code' => 'ABCDEF123456',
            'hash' => hash('sha256', 'x'),
        ]);

        $next = app(ReceiptNumberGenerator::class)->next($tenant->id, 2026);

        $this->assertSame(2, $next['sequence']);
        $this->assertSame('REC-2026-000002', $next['receipt_number']);
    }
}

