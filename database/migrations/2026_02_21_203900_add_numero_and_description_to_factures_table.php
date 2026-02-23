<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('factures', function (Blueprint $table) {
            if (! Schema::hasColumn('factures', 'numero')) {
                $table->string('numero')->nullable()->after('eleve_id');
            }

            if (! Schema::hasColumn('factures', 'description')) {
                $table->text('description')->nullable()->after('statut');
            }
        });

        if (Schema::hasColumn('factures', 'numero')) {
            DB::table('factures')
                ->whereNull('numero')
                ->orderBy('id')
                ->get(['id'])
                ->each(function ($facture): void {
                    DB::table('factures')
                        ->where('id', $facture->id)
                        ->update(['numero' => 'FCT' . str_pad((string) $facture->id, 8, '0', STR_PAD_LEFT)]);
                });
        }
    }

    public function down(): void
    {
        Schema::table('factures', function (Blueprint $table) {
            if (Schema::hasColumn('factures', 'description')) {
                $table->dropColumn('description');
            }

            if (Schema::hasColumn('factures', 'numero')) {
                $table->dropColumn('numero');
            }
        });
    }
};
