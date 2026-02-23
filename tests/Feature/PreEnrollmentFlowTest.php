<?php

use App\Models\Classe;
use App\Models\PreEnrollment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    $this->tenant = $tenant;
    $this->user = $user;
});

test('can create and approve pre enrollment', function () {
    $classe = Classe::factory()->create(['tenant_id' => $this->tenant->id]);

    $response = $this->actingAs($this->user)->post('/pre-enrollments', [
        'desired_class_id' => $classe->id,
        'student_last_name' => 'Diallo',
        'student_first_name' => 'Awa',
        'gender' => 'F',
        'birth_date' => '2014-05-10',
        'birth_place' => 'Dakar',
        'address' => 'Rue 10',
        'guardian_name' => 'Mamadou Diallo',
        'guardian_phone' => '770000000',
        'guardian_email' => 'parent@example.test',
        'notes' => 'Dossier complet',
    ]);

    $response->assertRedirect('/pre-enrollments');
    $pre = PreEnrollment::firstOrFail();
    expect($pre->status)->toBe('pending');

    $approve = $this->actingAs($this->user)->post("/pre-enrollments/{$pre->id}/approve");
    $approve->assertRedirect();
    $pre->refresh();
    expect($pre->status)->toBe('approved');
    expect($pre->validated_at)->not()->toBeNull();
});

test('approved pre enrollment can be enrolled into eleve', function () {
    $classe = Classe::factory()->create(['tenant_id' => $this->tenant->id]);

    $pre = PreEnrollment::create([
        'tenant_id' => $this->tenant->id,
        'desired_class_id' => $classe->id,
        'student_last_name' => 'Ba',
        'student_first_name' => 'Moussa',
        'gender' => 'M',
        'birth_date' => '2013-03-15',
        'guardian_name' => 'Ibrahima Ba',
        'guardian_phone' => '771111111',
        'guardian_email' => 'guardian@example.test',
        'status' => 'approved',
        'validated_at' => now(),
    ]);

    $response = $this->actingAs($this->user)->post("/pre-enrollments/{$pre->id}/enroll");
    $response->assertRedirect();

    $pre->refresh();
    expect($pre->status)->toBe('enrolled');
    expect($pre->enrolled_eleve_id)->not()->toBeNull();
    expect($pre->enrolled_at)->not()->toBeNull();

    $this->assertDatabaseHas('eleves', [
        'id' => $pre->enrolled_eleve_id,
        'tenant_id' => $this->tenant->id,
        'nom' => 'Ba',
        'prenom' => 'Moussa',
    ]);
});
