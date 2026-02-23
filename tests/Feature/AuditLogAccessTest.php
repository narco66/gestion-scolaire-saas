<?php

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('admin can view audit logs of own tenant', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('admin');
    $admin->assignRole('admin');

    AuditLog::create([
        'tenant_id' => $tenant->id,
        'user_id' => $admin->id,
        'event' => 'created',
        'auditable_type' => \App\Models\Eleve::class,
        'auditable_id' => 10,
        'old_values' => null,
        'new_values' => ['nom' => 'Test'],
        'ip_address' => '127.0.0.1',
        'url' => '/eleves',
        'method' => 'POST',
    ]);

    $response = $this->actingAs($admin)->get(route('audit-logs.index'));

    $response->assertOk();
    $response->assertSeeText('Journal');
    $response->assertSee('Eleve#10');
});

test('non authorized role cannot view audit logs', function () {
    $tenant = Tenant::factory()->create();
    $teacher = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('enseignant');
    $teacher->assignRole('enseignant');

    $response = $this->actingAs($teacher)->get(route('audit-logs.index'));

    $response->assertForbidden();
});

test('user with audit logs permission can view audit logs without admin role', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    Role::findOrCreate('parent');
    $user->assignRole('parent');
    $user->givePermissionTo(Permission::findOrCreate('audit-logs.view'));

    $response = $this->actingAs($user)->get(route('audit-logs.index'));

    $response->assertOk();
});
