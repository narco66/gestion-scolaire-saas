<?php

use App\Models\Classe;
use App\Models\EmploiDuTemps;
use App\Models\Enseignant;
use App\Models\Salle;
use App\Models\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function edtTestSalle(Tenant $tenant): Salle
{
    return Salle::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Salle X1',
        'capacite' => 30,
        'type' => 'Classe',
        'equipements' => ['Tableau'],
        'est_disponible' => true,
    ]);
}

test('database rejects exact duplicate emploi du temps slot', function () {
    $tenant = Tenant::factory()->create();
    $classe = Classe::factory()->create(['tenant_id' => $tenant->id]);
    $enseignant = Enseignant::factory()->create(['tenant_id' => $tenant->id]);
    $salle = edtTestSalle($tenant);

    EmploiDuTemps::create([
        'tenant_id' => $tenant->id,
        'classe_id' => $classe->id,
        'enseignant_id' => $enseignant->id,
        'salle_id' => $salle->id,
        'jour' => 'Lundi',
        'heure_debut' => '08:00',
        'heure_fin' => '10:00',
        'creneau' => '08:00-10:00',
        'matiere' => 'Maths',
        'remarques' => null,
    ]);

    $this->expectException(QueryException::class);

    EmploiDuTemps::create([
        'tenant_id' => $tenant->id,
        'classe_id' => $classe->id,
        'enseignant_id' => $enseignant->id,
        'salle_id' => $salle->id,
        'jour' => 'Lundi',
        'heure_debut' => '08:00',
        'heure_fin' => '10:00',
        'creneau' => '08:00-10:00',
        'matiere' => 'Maths',
        'remarques' => 'Doublon exact',
    ]);
});

