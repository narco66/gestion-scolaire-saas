<?php

namespace Tests\Feature\Finance;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Famille;
use App\Models\FeeCategory;
use App\Models\FeeSchedule;
use App\Models\SchoolYear;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InvoiceGenerationFromFeeSchedulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_generates_invoices_from_fee_schedules_and_prevents_duplicates_on_rerun(): void
    {
        ['tenant' => $tenant, 'user' => $user, 'classe' => $classe] = $this->makeFixture();

        $year = SchoolYear::create([
            'tenant_id' => $tenant->id,
            'name' => '2025-2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-07-31',
            'is_active' => true,
        ]);

        $catScolarite = FeeCategory::create([
            'tenant_id' => $tenant->id,
            'code' => 'SCOLARITE',
            'name' => 'Scolarite',
            'kind' => 'frais_scolaires',
            'is_active' => true,
        ]);
        $catExamen = FeeCategory::create([
            'tenant_id' => $tenant->id,
            'code' => 'EXAMEN',
            'name' => 'Examens',
            'kind' => 'frais_examens',
            'is_active' => true,
        ]);

        FeeSchedule::create([
            'tenant_id' => $tenant->id,
            'fee_category_id' => $catScolarite->id,
            'school_year_id' => $year->id,
            'academic_period_id' => null,
            'classe_id' => null,
            'billing_frequency' => 'monthly',
            'amount' => 25000,
            'version' => 1,
            'effective_from' => '2025-09-01',
            'effective_to' => null,
            'is_active' => true,
            'created_by' => $user->id,
        ]);

        FeeSchedule::create([
            'tenant_id' => $tenant->id,
            'fee_category_id' => $catExamen->id,
            'school_year_id' => $year->id,
            'academic_period_id' => null,
            'classe_id' => $classe->id,
            'billing_frequency' => 'one_shot',
            'amount' => 10000,
            'version' => 1,
            'effective_from' => '2025-09-01',
            'effective_to' => null,
            'is_active' => true,
            'created_by' => $user->id,
        ]);

        $payload = [
            'classe_id' => $classe->id,
            'school_year_id' => $year->id,
            'date_emission' => '2026-02-22',
            'echeance' => '2026-03-05',
            'description_prefix' => 'Generation test',
            'only_active_schedules' => '1',
        ];

        $this->actingAs($user)
            ->post(route('finance.invoices.generate.store'), $payload)
            ->assertRedirect(route('finance.invoices.generate.create'));

        $this->assertDatabaseCount('factures', 2);
        $this->assertDatabaseCount('invoice_items', 4);

        $totals = \App\Models\Facture::query()->pluck('montant')->map(fn ($m) => (float) $m)->all();
        sort($totals);
        $this->assertSame([35000.0, 35000.0], $totals);

        $this->actingAs($user)
            ->post(route('finance.invoices.generate.store'), $payload)
            ->assertRedirect(route('finance.invoices.generate.create'));

        $this->assertDatabaseCount('factures', 2);
        $this->assertDatabaseCount('invoice_items', 4);
    }

    private function makeFixture(): array
    {
        $tenant = Tenant::create([
            'nom' => 'Ecole Generation',
            'domaine' => 'ecole-generation.local',
            'actif' => true,
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'generation@example.test',
        ]);
        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        $famille = Famille::create([
            'tenant_id' => $tenant->id,
            'nom' => 'Famille Gen',
            'responsable_1' => 'Parent Gen',
            'responsable_2' => null,
            'adresse' => 'Rue',
            'code' => 'FAM-GEN',
            'statut' => 'active',
            'telephone' => '123',
            'email' => 'fam.gen@example.test',
        ]);

        $classe = Classe::create([
            'tenant_id' => $tenant->id,
            'nom' => '5e A',
            'cycle' => 'College',
            'niveau' => '5e',
            'effectif' => 2,
            'professeur_principal_id' => null,
            'annee_scolaire' => '2025-2026',
        ]);

        foreach ([1, 2] as $i) {
            Eleve::create([
                'tenant_id' => $tenant->id,
                'matricule' => 'ELV-GEN-'.$i,
                'nom' => 'NomGen'.$i,
                'prenom' => 'PrenomGen'.$i,
                'sexe' => $i % 2 ? 'M' : 'F',
                'date_naissance' => '2014-01-0'.$i,
                'lieu_naissance' => 'Ville',
                'adresse' => 'Rue',
                'telephone' => '000',
                'email' => "eleve.gen{$i}@example.test",
                'photo' => null,
                'famille_id' => $famille->id,
                'classe_id' => $classe->id,
                'etat_dossier' => 'inscrit',
            ]);
        }

        return compact('tenant', 'user', 'famille', 'classe');
    }
}

