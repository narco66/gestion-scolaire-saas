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

class PaymentRemindersTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_overdues_and_records_manual_reminder_history(): void
    {
        ['user' => $user, 'eleve' => $eleve, 'facture' => $facture] = $this->makeFixture();

        app(PaymentService::class)->recordForInvoice($facture, [
            'montant' => 30000,
            'date_paiement' => '2026-02-22',
            'mode' => 'especes',
        ], $user);

        $this->actingAs($user)
            ->get(route('payment-reminders.index'))
            ->assertOk()
            ->assertSee('Relances impayes')
            ->assertSee($eleve->matricule)
            ->assertSee('70 000');

        $this->actingAs($user)
            ->post(route('payment-reminders.store', $eleve), [
                'channel' => 'sms',
                'recipient' => '+221700000000',
                'subject' => 'Relance impaye',
                'message' => 'Merci de regulariser le solde.',
                'facture_id' => $facture->id,
                'remaining_amount_snapshot' => 70000,
            ])
            ->assertRedirect(route('payment-reminders.show', $eleve));

        $this->assertDatabaseHas('payment_reminders', [
            'eleve_id' => $eleve->id,
            'facture_id' => $facture->id,
            'channel' => 'sms',
            'status' => 'sent',
        ]);

        $this->actingAs($user)
            ->get(route('payment-reminders.show', $eleve))
            ->assertOk()
            ->assertSee('Historique de cet eleve')
            ->assertSee('+221700000000')
            ->assertSee('sms');
    }

    private function makeFixture(): array
    {
        $tenant = Tenant::create(['nom' => 'Ecole Relance', 'domaine' => 'ecole-relance.local', 'actif' => true]);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'email' => 'relance@example.test']);
        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        $famille = Famille::create([
            'tenant_id' => $tenant->id,
            'nom' => 'Famille Relance',
            'responsable_1' => 'Parent Relance',
            'responsable_2' => null,
            'adresse' => 'Rue',
            'code' => 'FAM-RMD',
            'statut' => 'active',
            'telephone' => '+221700000000',
            'email' => 'fam.relance@example.test',
        ]);
        $classe = Classe::create([
            'tenant_id' => $tenant->id,
            'nom' => '3e A',
            'cycle' => 'College',
            'niveau' => '3e',
            'effectif' => 1,
            'professeur_principal_id' => null,
            'annee_scolaire' => '2025-2026',
        ]);
        $eleve = Eleve::create([
            'tenant_id' => $tenant->id,
            'matricule' => 'ELV-RMD-1',
            'nom' => 'Impayé',
            'prenom' => 'Eleve',
            'sexe' => 'M',
            'date_naissance' => '2013-01-01',
            'lieu_naissance' => 'Ville',
            'adresse' => 'Rue',
            'telephone' => '+221700000000',
            'email' => 'eleve.relance@example.test',
            'photo' => null,
            'famille_id' => $famille->id,
            'classe_id' => $classe->id,
            'etat_dossier' => 'inscrit',
        ]);
        $facture = Facture::create([
            'numero' => 'FCT-RMD-1',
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

