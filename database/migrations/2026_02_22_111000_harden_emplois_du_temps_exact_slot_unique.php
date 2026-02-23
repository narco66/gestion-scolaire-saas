<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private string $uniqueIndex = 'edt_exact_slot_unique';

    public function up(): void
    {
        if (! Schema::hasTable('emplois_du_temps')) {
            return;
        }

        foreach (['tenant_id', 'classe_id', 'enseignant_id', 'salle_id', 'jour', 'heure_debut', 'heure_fin'] as $column) {
            if (! Schema::hasColumn('emplois_du_temps', $column)) {
                return;
            }
        }

        $duplicateGroups = DB::table('emplois_du_temps')
            ->select(
                'tenant_id',
                'classe_id',
                'enseignant_id',
                'salle_id',
                'jour',
                'heure_debut',
                'heure_fin',
                DB::raw('MAX(id) as keep_id'),
                DB::raw('COUNT(*) as c')
            )
            ->groupBy('tenant_id', 'classe_id', 'enseignant_id', 'salle_id', 'jour', 'heure_debut', 'heure_fin')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicateGroups as $group) {
            DB::table('emplois_du_temps')
                ->where('tenant_id', $group->tenant_id)
                ->where('classe_id', $group->classe_id)
                ->where('enseignant_id', $group->enseignant_id)
                ->where('salle_id', $group->salle_id)
                ->where('jour', $group->jour)
                ->where('heure_debut', $group->heure_debut)
                ->where('heure_fin', $group->heure_fin)
                ->where('id', '<>', $group->keep_id)
                ->delete();
        }

        Schema::table('emplois_du_temps', function (Blueprint $table): void {
            $table->unique(
                ['tenant_id', 'classe_id', 'enseignant_id', 'salle_id', 'jour', 'heure_debut', 'heure_fin'],
                $this->uniqueIndex
            );
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('emplois_du_temps')) {
            return;
        }

        Schema::table('emplois_du_temps', function (Blueprint $table): void {
            try {
                $table->dropUnique($this->uniqueIndex);
            } catch (\Throwable $e) {
                // no-op
            }
        });
    }
};
