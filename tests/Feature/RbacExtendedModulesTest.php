<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('user with familles.view permission can access familles index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('parent');
    $user->assignRole('parent');
    $user->givePermissionTo(Permission::findOrCreate('familles.view'));

    $response = $this->actingAs($user)->get('/familles');
    $response->assertOk();
});

test('user without familles permission cannot access familles index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('parent');
    $user->assignRole('parent');

    $response = $this->actingAs($user)->get('/familles');
    $response->assertForbidden();
});

test('user with classes.view permission can access classes index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('parent');
    $user->assignRole('parent');
    $user->givePermissionTo(Permission::findOrCreate('classes.view'));

    $response = $this->actingAs($user)->get('/classes');
    $response->assertOk();
});

test('user with notifications.view permission can access notifications index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('external');
    $user->assignRole('external');
    $user->givePermissionTo(Permission::findOrCreate('notifications.view'));

    $response = $this->actingAs($user)->get('/notifications');
    $response->assertOk();
});

test('user without notifications access cannot access notifications index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('external');
    $user->assignRole('external');

    $response = $this->actingAs($user)->get('/notifications');
    $response->assertForbidden();
});

test('user with matieres.view permission can access matieres index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('external');
    $user->assignRole('external');
    $user->givePermissionTo(Permission::findOrCreate('matieres.view'));

    $response = $this->actingAs($user)->get('/matieres');
    $response->assertOk();
});

test('user without matieres access cannot access matieres index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('external');
    $user->assignRole('external');

    $response = $this->actingAs($user)->get('/matieres');
    $response->assertForbidden();
});

test('user with salles.view permission can access salles index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('external');
    $user->assignRole('external');
    $user->givePermissionTo(Permission::findOrCreate('salles.view'));

    $response = $this->actingAs($user)->get('/salles');
    $response->assertOk();
});

test('user with enseignants.view permission can access enseignants index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('external');
    $user->assignRole('external');
    $user->givePermissionTo(Permission::findOrCreate('enseignants.view'));

    $response = $this->actingAs($user)->get('/enseignants');
    $response->assertOk();
});

test('user with emplois.view permission can access emplois du temps index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('external');
    $user->assignRole('external');
    $user->givePermissionTo(Permission::findOrCreate('emplois.view'));

    $response = $this->actingAs($user)->get('/emplois-du-temps');
    $response->assertOk();
});

test('user without emplois permission cannot access emplois du temps index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('external');
    $user->assignRole('external');

    $response = $this->actingAs($user)->get('/emplois-du-temps');
    $response->assertForbidden();
});

test('user with ressources.view permission can access ressources index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('external');
    $user->assignRole('external');
    $user->givePermissionTo(Permission::findOrCreate('ressources.view'));

    $response = $this->actingAs($user)->get('/ressources');
    $response->assertOk();
});

test('user without ressources permission cannot access ressources index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('external');
    $user->assignRole('external');

    $response = $this->actingAs($user)->get('/ressources');
    $response->assertForbidden();
});

test('user with programmes.view permission can access programmes index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('external');
    $user->assignRole('external');
    $user->givePermissionTo(Permission::findOrCreate('programmes.view'));

    $response = $this->actingAs($user)->get('/programmes');
    $response->assertOk();
});

test('user without programmes permission cannot access programmes index', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('external');
    $user->assignRole('external');

    $response = $this->actingAs($user)->get('/programmes');
    $response->assertForbidden();
});
