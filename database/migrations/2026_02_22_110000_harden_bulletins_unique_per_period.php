<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private string $legacyIndex = 'bulletin_tenant_eleve_period_idx';
    private string $uniqueIndex = 'bulletins_tenant_eleve_period_unique';

    public function up(): void
    {
        if (! Schema::hasTable('bulletins') || ! Schema::hasColumn('bulletins', 'academic_period_id')) {
            return;
        }

        // Nettoyage minimal: garde le plus recent bulletin (id max) pour chaque doublon strict.
        $duplicateGroups = DB::table('bulletins')
            ->select('tenant_id', 'eleve_id', 'academic_period_id', DB::raw('MAX(id) as keep_id'), DB::raw('COUNT(*) as c'))
            ->whereNotNull('academic_period_id')
            ->groupBy('tenant_id', 'eleve_id', 'academic_period_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicateGroups as $group) {
            DB::table('bulletins')
                ->where('tenant_id', $group->tenant_id)
                ->where('eleve_id', $group->eleve_id)
                ->where('academic_period_id', $group->academic_period_id)
                ->where('id', '<>', $group->keep_id)
                ->delete();
        }

        Schema::table('bulletins', function (Blueprint $table): void {
            // On conserve l'index legacy: sous MySQL il peut etre reutilise pour une FK
            // (prefixe gauche), et son drop peut echouer avec "needed in a foreign key constraint".
            $table->unique(['tenant_id', 'eleve_id', 'academic_period_id'], $this->uniqueIndex);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('bulletins') || ! Schema::hasColumn('bulletins', 'academic_period_id')) {
            return;
        }

        Schema::table('bulletins', function (Blueprint $table): void {
            try {
                $table->dropUnique($this->uniqueIndex);
            } catch (\Throwable $e) {
                // no-op
            }
        });

        Schema::table('bulletins', function (Blueprint $table): void {
            try {
                $table->index(['tenant_id', 'eleve_id', 'academic_period_id'], $this->legacyIndex);
            } catch (\Throwable $e) {
                // no-op
            }
        });
    }
};
