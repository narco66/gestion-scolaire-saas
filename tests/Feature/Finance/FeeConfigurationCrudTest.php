<?php

namespace Tests\Feature\Finance;

use App\Models\Classe;
use App\Models\FeeCategory;
use App\Models\FeeSchedule;
use App\Models\SchoolYear;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FeeConfigurationCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_fee_categories_and_versioned_schedules(): void
    {
        ['user' => $user, 'tenant' => $tenant] = $this->makeUserFixture();
        $this->actingAs($user);

        $this->get(route('fee-categories.index'))
            ->assertOk();

        $this->post(route('fee-categories.store'), [
            'code' => 'SCOLARITE-BASE',
            'name' => 'Scolarite de base',
            'kind' => 'frais_scolaires',
            'description' => 'Tarif standard',
            'is_active' => 1,
        ])->assertRedirect(route('fee-categories.index'));

        $category = FeeCategory::query()->where('tenant_id', $tenant->id)->where('code', 'SCOLARITE-BASE')->firstOrFail();

        $schoolYear = SchoolYear::create([
            'tenant_id' => $tenant->id,
            'name' => '2025-2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-07-31',
            'is_active' => true,
        ]);

        $classe = Classe::create([
            'tenant_id' => $tenant->id,
            'nom' => '6e A',
            'cycle' => 'College',
            'niveau' => '6e',
            'effectif' => 30,
            'professeur_principal_id' => null,
            'annee_scolaire' => '2025-2026',
        ]);

        $this->post(route('fee-schedules.store'), [
            'fee_category_id' => $category->id,
            'school_year_id' => $schoolYear->id,
            'classe_id' => $classe->id,
            'academic_period_id' => null,
            'billing_frequency' => 'monthly',
            'amount' => 25000,
            'effective_from' => '2025-09-01',
            'effective_to' => null,
            'is_active' => 1,
        ])->assertRedirect(route('fee-schedules.index'));

        $scheduleV1 = FeeSchedule::query()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame(1, $scheduleV1->version);
        $this->assertTrue((bool) $scheduleV1->is_active);

        $this->post(route('fee-schedules.store'), [
            'fee_category_id' => $category->id,
            'school_year_id' => $schoolYear->id,
            'classe_id' => $classe->id,
            'academic_period_id' => null,
            'billing_frequency' => 'monthly',
            'amount' => 30000,
            'effective_from' => '2025-10-01',
            'effective_to' => null,
            'is_active' => 1,
        ])->assertRedirect(route('fee-schedules.index'));

        $this->assertDatabaseHas('fee_schedules', [
            'id' => $scheduleV1->id,
            'is_active' => 0,
        ]);

        $scheduleV2 = FeeSchedule::query()->where('tenant_id', $tenant->id)->orderByDesc('id')->firstOrFail();
        $this->assertSame(2, $scheduleV2->version);
        $this->assertSame('30000.00', number_format((float) $scheduleV2->amount, 2, '.', ''));

        $this->get(route('fee-schedules.index'))
            ->assertOk()
            ->assertSee('Scolarite de base');
    }

    private function makeUserFixture(): array
    {
        $tenant = Tenant::create([
            'nom' => 'Ecole Finance',
            'domaine' => 'ecole-finance.local',
            'actif' => true,
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'finance-admin@example.test',
        ]);

        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');

        return compact('tenant', 'user');
    }
}

