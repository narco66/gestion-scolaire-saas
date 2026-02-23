<?php

use App\Models\Tenant;
use App\Models\User;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Salle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('enseignant store validates required fields', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    $response = $this->actingAs($user)->from('/enseignants/create')->post('/enseignants', [
        'nom' => '',
        'prenom' => '',
    ]);

    $response->assertRedirect('/enseignants/create');
    $response->assertSessionHasErrors(['nom', 'prenom']);
});

test('matiere store validates coefficient bounds', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    $response = $this->actingAs($user)->from('/matieres/create')->post('/matieres', [
        'nom' => 'Maths',
        'code' => 'MTH',
        'description' => 'desc',
        'coefficient' => 0,
    ]);

    $response->assertRedirect('/matieres/create');
    $response->assertSessionHasErrors(['coefficient']);
});

test('salle store validates required fields', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    $response = $this->actingAs($user)->from('/salles/create')->post('/salles', [
        'nom' => '',
        'capacite' => -1,
    ]);

    $response->assertRedirect('/salles/create');
    $response->assertSessionHasErrors(['nom', 'capacite']);
});

test('programme store validates end date after or equal start date', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    $response = $this->actingAs($user)->from('/programmes/create')->post('/programmes', [
        'matiere' => 'Maths',
        'niveau' => '6e',
        'annee' => '2026-2027',
        'date_debut' => '2026-09-10',
        'date_fin' => '2026-09-01',
    ]);

    $response->assertRedirect('/programmes/create');
    $response->assertSessionHasErrors(['date_fin']);
});

test('ressource store validates required fields', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    $response = $this->actingAs($user)->from('/ressources/create')->post('/ressources', [
        'type' => '',
        'nom' => '',
    ]);

    $response->assertRedirect('/ressources/create');
    $response->assertSessionHasErrors(['type', 'nom']);
});

test('emploi du temps store validates required fields', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    $response = $this->actingAs($user)->from('/emplois-du-temps/create')->post('/emplois-du-temps', [
        'jour' => '',
        'heure_debut' => '',
        'heure_fin' => '',
        'matiere' => '',
    ]);

    $response->assertRedirect('/emplois-du-temps/create');
    $response->assertSessionHasErrors(['classe_id', 'enseignant_id', 'salle_id', 'jour', 'heure_debut', 'heure_fin', 'matiere']);
});

test('programme store accepts valid payload', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    $response = $this->actingAs($user)->post('/programmes', [
        'matiere' => 'Maths',
        'niveau' => '6e',
        'annee' => '2026-2027',
        'progression' => 'Chapitre 1',
        'date_debut' => '2026-09-01',
        'date_fin' => '2026-09-10',
    ]);

    $response->assertRedirect('/programmes');
    $this->assertDatabaseHas('programmes', [
        'tenant_id' => $tenant->id,
        'matiere' => 'Maths',
        'niveau' => '6e',
    ]);
});

test('ressource store accepts valid payload', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    $response = $this->actingAs($user)->post('/ressources', [
        'type' => 'Materiel',
        'nom' => 'Projecteur',
        'etat' => 'bon',
        'affectation' => 'Salle A',
        'planning' => ['lundi' => '8h-10h'],
    ]);

    $response->assertRedirect('/ressources');
    $this->assertDatabaseHas('ressources', [
        'tenant_id' => $tenant->id,
        'type' => 'Materiel',
        'nom' => 'Projecteur',
    ]);
});

test('emploi du temps store accepts valid payload', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    Role::findOrCreate('admin');
    $user->assignRole('admin');

    $classe = Classe::factory()->create(['tenant_id' => $tenant->id]);
    $enseignant = Enseignant::factory()->create(['tenant_id' => $tenant->id]);
    $salle = Salle::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Salle A',
        'capacite' => 30,
        'type' => 'Classe',
        'equipements' => ['tableau'],
    ]);

    $response = $this->actingAs($user)->post('/emplois-du-temps', [
        'classe_id' => $classe->id,
        'enseignant_id' => $enseignant->id,
        'salle_id' => $salle->id,
        'jour' => 'Lundi',
        'heure_debut' => '08:00',
        'heure_fin' => '10:00',
        'matiere' => 'Maths',
    ]);

    $response->assertRedirect('/emplois-du-temps');
    $this->assertDatabaseHas('emplois_du_temps', [
        'tenant_id' => $tenant->id,
        'classe_id' => $classe->id,
        'enseignant_id' => $enseignant->id,
        'salle_id' => $salle->id,
        'heure_debut' => '08:00',
        'heure_fin' => '10:00',
        'matiere' => 'Maths',
    ]);
});
