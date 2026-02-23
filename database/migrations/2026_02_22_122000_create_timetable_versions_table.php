<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timetable_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('timetable_id')->constrained('timetables')->cascadeOnDelete();
            $table->unsignedInteger('version_no');
            $table->string('event_type', 50); // created, published, entry.created, exception.updated...
            $table->string('label', 160)->nullable();
            $table->json('snapshot');
            $table->json('meta')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['timetable_id', 'version_no'], 'tt_versions_timetable_version_unique');
            $table->index(['tenant_id', 'timetable_id', 'created_at'], 'tt_versions_lookup_idx');
            $table->index(['tenant_id', 'event_type'], 'tt_versions_event_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_versions');
    }
};

