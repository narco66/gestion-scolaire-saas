<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluations', function (Blueprint $table): void {
            if (! Schema::hasColumn('evaluations', 'academic_period_id')) {
                $table->foreignId('academic_period_id')->nullable()->after('eleve_id')->constrained('academic_periods')->nullOnDelete();
                $table->index(['tenant_id', 'eleve_id', 'academic_period_id'], 'eval_tenant_eleve_period_idx');
            }
        });

        Schema::table('bulletins', function (Blueprint $table): void {
            if (! Schema::hasColumn('bulletins', 'academic_period_id')) {
                $table->foreignId('academic_period_id')->nullable()->after('eleve_id')->constrained('academic_periods')->nullOnDelete();
                $table->index(['tenant_id', 'eleve_id', 'academic_period_id'], 'bulletin_tenant_eleve_period_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table): void {
            if (Schema::hasColumn('evaluations', 'academic_period_id')) {
                $table->dropIndex('eval_tenant_eleve_period_idx');
                $table->dropConstrainedForeignId('academic_period_id');
            }
        });

        Schema::table('bulletins', function (Blueprint $table): void {
            if (Schema::hasColumn('bulletins', 'academic_period_id')) {
                $table->dropIndex('bulletin_tenant_eleve_period_idx');
                $table->dropConstrainedForeignId('academic_period_id');
            }
        });
    }
};
