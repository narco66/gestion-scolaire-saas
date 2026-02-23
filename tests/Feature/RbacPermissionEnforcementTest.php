<?php

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Famille;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('user with evaluations.create permission can create evaluation', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('parent');
    $user->assignRole('parent');
    $user->givePermissionTo(Permission::findOrCreate('evaluations.create'));

    $classe = Classe::factory()->create(['tenant_id' => $tenant->id]);
    $famille = Famille::factory()->create(['tenant_id' => $tenant->id]);
    $eleve = Eleve::factory()->create([
        'tenant_id' => $tenant->id,
        'classe_id' => $classe->id,
        'famille_id' => $famille->id,
    ]);

    $response = $this->actingAs($user)->post('/evaluations', [
        'eleve_id' => $eleve->id,
        'matiere' => 'Maths',
        'note' => 12.5,
        'type' => 'Devoir',
        'date' => '2026-02-01',
        'commentaire' => 'RBAC permission test',
    ]);

    $response->assertRedirect('/evaluations');
    $this->assertDatabaseHas('evaluations', [
        'tenant_id' => $tenant->id,
        'eleve_id' => $eleve->id,
        'matiere' => 'Maths',
    ]);
});

test('user without facture permissions cannot access facture index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('parent');
    $user->assignRole('parent');

    $response = $this->actingAs($user)->get('/factures');

    $response->assertForbidden();
});

test('comptable role can access paiement index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('comptable');
    $user->assignRole('comptable');

    $response = $this->actingAs($user)->get('/paiements');

    $response->assertOk();
});

test('user with eleves.view permission can access eleves index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('parent');
    $user->assignRole('parent');
    $user->givePermissionTo(Permission::findOrCreate('eleves.view'));

    $response = $this->actingAs($user)->get('/eleves');

    $response->assertOk();
});

test('user without eleves permissions cannot access eleves index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('parent');
    $user->assignRole('parent');

    $response = $this->actingAs($user)->get('/eleves');

    $response->assertForbidden();
});
