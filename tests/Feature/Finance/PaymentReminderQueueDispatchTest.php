<?php

namespace Tests\Feature\Finance;

use App\Jobs\Finance\DispatchPaymentReminderJob;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Facture;
use App\Models\Famille;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaymentReminderQueueDispatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_reminder_is_queued_and_job_is_dispatched(): void
    {
        Queue::fake();

        ['user' => $user, 'eleve' => $eleve, 'facture' => $facture] = $this->makeFixture();

        $this->actingAs($user)
            ->post(route('payment-reminders.store', $eleve), [
                'channel' => 'email',
                'recipient' => 'parent@example.test',
                'subject' => 'Relance impaye',
                'message' => 'Merci de regler le solde.',
                'facture_id' => $facture->id,
                'remaining_amount_snapshot' => 100000,
            ])
            ->assertRedirect(route('payment-reminders.show', $eleve));

        $this->assertDatabaseHas('payment_reminders', [
            'eleve_id' => $eleve->id,
            'channel' => 'email',
            'status' => 'queued',
            'recipient' => 'parent@example.test',
        ]);

        Queue::assertPushed(DispatchPaymentReminderJob::class, function (DispatchPaymentReminderJob $job) {
            return $job->paymentReminderId > 0;
        });
    }

    private function makeFixture(): array
    {
        $tenant = Tenant::create(['nom' => 'Ecole Queue', 'domaine' => 'ecole-queue.local', 'actif' => true]);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'email' => 'queue@example.test']);
        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        $famille = Famille::create([
            'tenant_id' => $tenant->id,
            'nom' => 'Famille Queue',
            'responsable_1' => 'Parent',
            'responsable_2' => null,
            'adresse' => 'Rue',
            'code' => 'FAM-QUE',
            'statut' => 'active',
            'telephone' => '000',
            'email' => 'parent@example.test',
        ]);
        $classe = Classe::create([
            'tenant_id' => $tenant->id,
            'nom' => '2nde A',
            'cycle' => 'Lycee',
            'niveau' => '2nde',
            'effectif' => 1,
            'professeur_principal_id' => null,
            'annee_scolaire' => '2025-2026',
        ]);
        $eleve = Eleve::create([
            'tenant_id' => $tenant->id,
            'matricule' => 'ELV-QUE-1',
            'nom' => 'Queue',
            'prenom' => 'Student',
            'sexe' => 'F',
            'date_naissance' => '2012-01-01',
            'lieu_naissance' => 'Ville',
            'adresse' => 'Rue',
            'telephone' => '111',
            'email' => 'eleve.queue@example.test',
            'photo' => null,
            'famille_id' => $famille->id,
            'classe_id' => $classe->id,
            'etat_dossier' => 'inscrit',
        ]);
        $facture = Facture::create([
            'numero' => 'FCT-QUE-1',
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

