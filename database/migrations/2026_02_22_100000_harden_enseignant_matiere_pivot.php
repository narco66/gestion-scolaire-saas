<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('enseignant_matiere')) {
            return;
        }

        // Nettoie les doublons historiques (meme enseignant_id + matiere_id) avant ajout de contrainte unique.
        $duplicates = DB::table('enseignant_matiere')
            ->select('enseignant_id', 'matiere_id', DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as c'))
            ->groupBy('enseignant_id', 'matiere_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $row) {
            DB::table('enseignant_matiere')
                ->where('enseignant_id', $row->enseignant_id)
                ->where('matiere_id', $row->matiere_id)
                ->where('id', '!=', $row->keep_id)
                ->delete();
        }

        Schema::table('enseignant_matiere', function (Blueprint $table): void {
            $table->unique(['enseignant_id', 'matiere_id'], 'enseignant_matiere_unique_link');
            $table->index(['matiere_id', 'enseignant_id'], 'enseignant_matiere_lookup_idx');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('enseignant_matiere')) {
            return;
        }

        Schema::table('enseignant_matiere', function (Blueprint $table): void {
            try {
                $table->dropUnique('enseignant_matiere_unique_link');
            } catch (\Throwable $e) {
            }
            try {
                $table->dropIndex('enseignant_matiere_lookup_idx');
            } catch (\Throwable $e) {
            }
        });
    }
};

