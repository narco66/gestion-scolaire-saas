<?php

use App\Models\Classe;
use App\Models\EmploiDuTemps;
use App\Models\Enseignant;
use App\Models\Salle;
use App\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function edtAuditSalle(Tenant $tenant): Salle
{
    return Salle::create([
        'tenant_id' => $tenant->id,
        'nom' => 'Salle Z1',
        'capacite' => 25,
        'type' => 'Classe',
        'equipements' => ['Tableau'],
        'est_disponible' => true,
    ]);
}

test('emploi du temps duplicate audit command reports exact duplicate groups', function () {
    Schema::table('emplois_du_temps', function (Blueprint $table): void {
        $table->dropUnique('edt_exact_slot_unique');
    });

    $tenant = Tenant::factory()->create();
    $classe = Classe::factory()->create(['tenant_id' => $tenant->id]);
    $enseignant = Enseignant::factory()->create(['tenant_id' => $tenant->id]);
    $salle = edtAuditSalle($tenant);

    $r1 = EmploiDuTemps::create([
        'tenant_id' => $tenant->id,
        'classe_id' => $classe->id,
        'enseignant_id' => $enseignant->id,
        'salle_id' => $salle->id,
        'jour' => 'Mardi',
        'heure_debut' => '09:00',
        'heure_fin' => '11:00',
        'creneau' => '09:00-11:00',
        'matiere' => 'Physique',
        'remarques' => null,
    ]);
    $r2 = EmploiDuTemps::create([
        'tenant_id' => $tenant->id,
        'classe_id' => $classe->id,
        'enseignant_id' => $enseignant->id,
        'salle_id' => $salle->id,
        'jour' => 'Mardi',
        'heure_debut' => '09:00',
        'heure_fin' => '11:00',
        'creneau' => '09:00-11:00',
        'matiere' => 'Physique',
        'remarques' => 'duplique',
    ]);

    Artisan::call('emplois-du-temps:audit-duplicates', ['--json' => true, '--tenant_id' => $tenant->id]);
    $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

    expect($payload['summary']['groups'])->toBe(1);
    expect($payload['summary']['rows_to_delete'])->toBe(1);
    expect($payload['duplicates'][0]['tenant_id'])->toBe($tenant->id);
    expect($payload['duplicates'][0]['classe_id'])->toBe($classe->id);
    expect($payload['duplicates'][0]['enseignant_id'])->toBe($enseignant->id);
    expect($payload['duplicates'][0]['salle_id'])->toBe($salle->id);
    expect($payload['duplicates'][0]['jour'])->toBe('Mardi');
    expect($payload['duplicates'][0]['heure_debut'])->toBe('09:00');
    expect($payload['duplicates'][0]['heure_fin'])->toBe('11:00');
    expect($payload['duplicates'][0]['keep_id'])->toBe(max($r1->id, $r2->id));
    expect($payload['duplicates'][0]['delete_ids'])->toBe([min($r1->id, $r2->id)]);
});

