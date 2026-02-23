<?php

use App\Models\AcademicPeriod;
use App\Models\Eleve;
use App\Models\Evaluation;
use App\Models\Famille;
use App\Models\Matiere;
use App\Models\SchoolYear;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('bulletin moyenne is auto calculated with matiere coefficients', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    $year = SchoolYear::create([
        'tenant_id' => $tenant->id,
        'name' => '2026-2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-07-15',
        'is_active' => true,
    ]);

    $period = AcademicPeriod::create([
        'tenant_id' => $tenant->id,
        'school_year_id' => $year->id,
        'name' => 'Trimestre 1',
        'type' => 'trimester',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-20',
        'is_closed' => false,
    ]);

    $famille = Famille::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Diallo',
        'responsable_1' => 'Mamadou Diallo',
        'adresse' => 'Rue 1',
        'code' => 'FML-1001',
        'statut' => 'active',
        'telephone' => '770000000',
        'email' => 'parent@example.test',
    ]);

    $eleve = Eleve::create([
        'tenant_id' => $tenant->id,
        'matricule' => 'ELV-TEST-01',
        'nom' => 'Diallo',
        'prenom' => 'Awa',
        'date_naissance' => '2013-02-10',
        'famille_id' => $famille->id,
        'classe_id' => null,
        'etat_dossier' => 'inscrit',
    ]);

    Matiere::create(['tenant_id' => $tenant->id, 'nom' => 'Maths', 'coefficient' => 3]);
    Matiere::create(['tenant_id' => $tenant->id, 'nom' => 'Francais', 'coefficient' => 2]);

    Evaluation::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'matiere' => 'Maths',
        'note' => 10,
        'type' => 'Devoir',
        'date' => '2026-10-01',
    ]);
    Evaluation::create([
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'matiere' => 'Francais',
        'note' => 14,
        'type' => 'Devoir',
        'date' => '2026-10-02',
    ]);

    $response = $this->actingAs($user)->post('/bulletins', [
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'periode' => 'Trimestre 1',
        'moyenne' => null,
        'appreciations' => 'Bien',
        'signature' => 'Direction',
    ]);

    $response->assertRedirect('/bulletins');

    // Weighted average = (10*3 + 14*2) / (3+2) = 11.6
    $this->assertDatabaseHas('bulletins', [
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'academic_period_id' => $period->id,
        'moyenne' => 11.6,
    ]);
});
