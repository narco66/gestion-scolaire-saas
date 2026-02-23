<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bulletins:audit-duplicates {--tenant_id=} {--json}', function () {
    $tenantId = $this->option('tenant_id');

    $groupsQuery = DB::table('bulletins')
        ->select(
            'tenant_id',
            'eleve_id',
            'academic_period_id',
            DB::raw('COUNT(*) as duplicate_count'),
            DB::raw('MAX(id) as keep_id')
        )
        ->whereNotNull('academic_period_id')
        ->groupBy('tenant_id', 'eleve_id', 'academic_period_id')
        ->havingRaw('COUNT(*) > 1');

    if ($tenantId !== null && $tenantId !== '') {
        $groupsQuery->where('tenant_id', (int) $tenantId);
    }

    $groups = $groupsQuery
        ->orderBy('tenant_id')
        ->orderBy('eleve_id')
        ->orderBy('academic_period_id')
        ->get();

    $details = $groups->map(function ($group) {
        $rows = DB::table('bulletins')
            ->select('id', 'created_at', 'moyenne', 'periode')
            ->where('tenant_id', $group->tenant_id)
            ->where('eleve_id', $group->eleve_id)
            ->where('academic_period_id', $group->academic_period_id)
            ->orderBy('id')
            ->get();

        return [
            'tenant_id' => (int) $group->tenant_id,
            'eleve_id' => (int) $group->eleve_id,
            'academic_period_id' => (int) $group->academic_period_id,
            'duplicate_count' => (int) $group->duplicate_count,
            'keep_id' => (int) $group->keep_id,
            'delete_ids' => $rows->pluck('id')->filter(fn ($id) => (int) $id !== (int) $group->keep_id)->values()->all(),
            'rows' => $rows->map(fn ($row) => [
                'id' => (int) $row->id,
                'periode' => $row->periode,
                'moyenne' => $row->moyenne !== null ? (float) $row->moyenne : null,
                'created_at' => $row->created_at,
            ])->all(),
        ];
    })->values();

    $summary = [
        'groups' => $details->count(),
        'rows_to_delete' => $details->sum(fn ($d) => count($d['delete_ids'])),
        'rows_to_keep' => $details->sum(fn ($d) => 1),
    ];

    if ($this->option('json')) {
        $this->line(json_encode([
            'summary' => $summary,
            'duplicates' => $details,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }

    $this->info('Audit des doublons de bulletins (dry-run)');
    $this->line('Groupes detectes: ' . $summary['groups']);
    $this->line('Lignes a supprimer (si nettoyage): ' . $summary['rows_to_delete']);

    if ($details->isEmpty()) {
        $this->info('Aucun doublon detecte.');
        return self::SUCCESS;
    }

    foreach ($details as $duplicate) {
        $this->newLine();
        $this->line(sprintf(
            'Tenant %d | Eleve %d | Periode %d | count=%d | keep_id=%d | delete_ids=%s',
            $duplicate['tenant_id'],
            $duplicate['eleve_id'],
            $duplicate['academic_period_id'],
            $duplicate['duplicate_count'],
            $duplicate['keep_id'],
            implode(',', $duplicate['delete_ids'])
        ));
    }

    return self::SUCCESS;
})->purpose('Audit (dry-run) des doublons de bulletins par tenant/eleve/periode academique');

Artisan::command('emplois-du-temps:audit-duplicates {--tenant_id=} {--json}', function () {
    $tenantId = $this->option('tenant_id');

    $groupsQuery = DB::table('emplois_du_temps')
        ->select(
            'tenant_id',
            'classe_id',
            'enseignant_id',
            'salle_id',
            'jour',
            'heure_debut',
            'heure_fin',
            DB::raw('COUNT(*) as duplicate_count'),
            DB::raw('MAX(id) as keep_id')
        )
        ->groupBy('tenant_id', 'classe_id', 'enseignant_id', 'salle_id', 'jour', 'heure_debut', 'heure_fin')
        ->havingRaw('COUNT(*) > 1');

    if ($tenantId !== null && $tenantId !== '') {
        $groupsQuery->where('tenant_id', (int) $tenantId);
    }

    $groups = $groupsQuery
        ->orderBy('tenant_id')
        ->orderBy('jour')
        ->orderBy('heure_debut')
        ->get();

    $details = $groups->map(function ($group) {
        $rows = DB::table('emplois_du_temps')
            ->select('id', 'matiere', 'creneau', 'created_at')
            ->where('tenant_id', $group->tenant_id)
            ->where('classe_id', $group->classe_id)
            ->where('enseignant_id', $group->enseignant_id)
            ->where('salle_id', $group->salle_id)
            ->where('jour', $group->jour)
            ->where('heure_debut', $group->heure_debut)
            ->where('heure_fin', $group->heure_fin)
            ->orderBy('id')
            ->get();

        return [
            'tenant_id' => (int) $group->tenant_id,
            'classe_id' => (int) $group->classe_id,
            'enseignant_id' => (int) $group->enseignant_id,
            'salle_id' => (int) $group->salle_id,
            'jour' => $group->jour,
            'heure_debut' => $group->heure_debut,
            'heure_fin' => $group->heure_fin,
            'duplicate_count' => (int) $group->duplicate_count,
            'keep_id' => (int) $group->keep_id,
            'delete_ids' => $rows->pluck('id')->filter(fn ($id) => (int) $id !== (int) $group->keep_id)->values()->all(),
            'rows' => $rows->map(fn ($row) => [
                'id' => (int) $row->id,
                'matiere' => $row->matiere,
                'creneau' => $row->creneau,
                'created_at' => $row->created_at,
            ])->all(),
        ];
    })->values();

    $summary = [
        'groups' => $details->count(),
        'rows_to_delete' => $details->sum(fn ($d) => count($d['delete_ids'])),
        'rows_to_keep' => $details->sum(fn ($d) => 1),
    ];

    if ($this->option('json')) {
        $this->line(json_encode([
            'summary' => $summary,
            'duplicates' => $details,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }

    $this->info('Audit des doublons exacts d\'emplois du temps (dry-run)');
    $this->line('Groupes detectes: ' . $summary['groups']);
    $this->line('Lignes a supprimer (si nettoyage): ' . $summary['rows_to_delete']);

    if ($details->isEmpty()) {
        $this->info('Aucun doublon detecte.');
        return self::SUCCESS;
    }

    foreach ($details as $duplicate) {
        $this->newLine();
        $this->line(sprintf(
            'Tenant %d | Classe %d | Ens %d | Salle %d | %s %s-%s | count=%d | keep_id=%d | delete_ids=%s',
            $duplicate['tenant_id'],
            $duplicate['classe_id'],
            $duplicate['enseignant_id'],
            $duplicate['salle_id'],
            $duplicate['jour'],
            $duplicate['heure_debut'],
            $duplicate['heure_fin'],
            $duplicate['duplicate_count'],
            $duplicate['keep_id'],
            implode(',', $duplicate['delete_ids'])
        ));
    }

    return self::SUCCESS;
})->purpose('Audit (dry-run) des doublons exacts d\'emplois du temps');
