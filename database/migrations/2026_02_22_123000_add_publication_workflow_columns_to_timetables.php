<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timetables', function (Blueprint $table): void {
            $table->foreignId('based_on_timetable_id')
                ->nullable()
                ->after('academic_period_id')
                ->constrained('timetables')
                ->nullOnDelete();

            $table->foreignId('superseded_by_timetable_id')
                ->nullable()
                ->after('published_by_user_id')
                ->constrained('timetables')
                ->nullOnDelete();

            $table->unsignedInteger('published_revision')
                ->nullable()
                ->after('published_at');

            $table->index(['tenant_id', 'based_on_timetable_id'], 'timetables_based_on_idx');
            $table->index(['tenant_id', 'superseded_by_timetable_id'], 'timetables_superseded_idx');
            $table->index(['tenant_id', 'school_year_id', 'academic_period_id', 'week_pattern', 'status'], 'timetables_publish_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::table('timetables', function (Blueprint $table): void {
            $table->dropIndex('timetables_based_on_idx');
            $table->dropIndex('timetables_superseded_idx');
            $table->dropIndex('timetables_publish_scope_idx');
            $table->dropConstrainedForeignId('based_on_timetable_id');
            $table->dropConstrainedForeignId('superseded_by_timetable_id');
            $table->dropColumn('published_revision');
        });
    }
};

