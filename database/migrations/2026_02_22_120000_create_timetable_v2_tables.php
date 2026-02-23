<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_slots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('label', 80);
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'label']);
            $table->unique(['tenant_id', 'start_time', 'end_time']);
            $table->index(['tenant_id', 'is_active', 'sort_order']);
        });

        Schema::create('timetables', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->foreignId('school_year_id')->nullable()->constrained('school_years')->nullOnDelete();
            $table->foreignId('academic_period_id')->nullable()->constrained('academic_periods')->nullOnDelete();
            $table->string('week_pattern', 20)->default('standard'); // standard, A, B
            $table->string('status', 20)->default('draft'); // draft, published, archived
            $table->boolean('use_time_slots')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('published_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'school_year_id', 'academic_period_id']);
        });

        Schema::create('timetable_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('timetable_id')->constrained('timetables')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1=lundi ... 7=dimanche
            $table->time('start_time');
            $table->time('end_time');
            $table->foreignId('time_slot_id')->nullable()->constrained('time_slots')->nullOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('enseignant_id')->constrained('enseignants')->cascadeOnDelete();
            $table->foreignId('salle_id')->constrained('salles')->cascadeOnDelete();
            $table->foreignId('matiere_id')->nullable()->constrained('matieres')->nullOnDelete();
            $table->string('subject_label', 120)->nullable();
            $table->string('group_label', 80)->nullable();
            $table->string('recurrence_rule', 30)->default('weekly'); // weekly, biweekly_a, biweekly_b
            $table->string('status', 20)->default('draft'); // draft, published, cancelled
            $table->text('notes')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'timetable_id', 'day_of_week']);
            $table->index(['tenant_id', 'classe_id', 'day_of_week', 'start_time'], 'tt_entries_class_idx');
            $table->index(['tenant_id', 'enseignant_id', 'day_of_week', 'start_time'], 'tt_entries_teacher_idx');
            $table->index(['tenant_id', 'salle_id', 'day_of_week', 'start_time'], 'tt_entries_room_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_entries');
        Schema::dropIfExists('timetables');
        Schema::dropIfExists('time_slots');
    }
};
