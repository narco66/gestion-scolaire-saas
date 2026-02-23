<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timetable_exceptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('timetable_id')->nullable()->constrained('timetables')->nullOnDelete();
            $table->date('exception_date');
            $table->string('label', 120);
            $table->string('type', 30)->default('holiday'); // holiday,event,exam,closure,custom
            $table->string('scope', 20)->default('all'); // all,class,teacher,room
            $table->foreignId('classe_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('enseignant_id')->nullable()->constrained('enseignants')->nullOnDelete();
            $table->foreignId('salle_id')->nullable()->constrained('salles')->nullOnDelete();
            $table->time('start_time')->nullable(); // null = all day
            $table->time('end_time')->nullable();
            $table->boolean('blocks_scheduling')->default(true);
            $table->string('status', 20)->default('active'); // active,cancelled
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'exception_date', 'status'], 'tt_exc_date_idx');
            $table->index(['tenant_id', 'timetable_id', 'exception_date'], 'tt_exc_tt_date_idx');
            $table->index(['tenant_id', 'scope', 'exception_date'], 'tt_exc_scope_date_idx');
        });

        Schema::create('timetable_replacements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('timetable_id')->constrained('timetables')->cascadeOnDelete();
            $table->foreignId('timetable_entry_id')->constrained('timetable_entries')->cascadeOnDelete();
            $table->date('replacement_date');
            $table->foreignId('replacement_enseignant_id')->nullable()->constrained('enseignants')->nullOnDelete();
            $table->foreignId('replacement_salle_id')->nullable()->constrained('salles')->nullOnDelete();
            $table->foreignId('replacement_matiere_id')->nullable()->constrained('matieres')->nullOnDelete();
            $table->time('start_time')->nullable(); // fallback to source entry if null
            $table->time('end_time')->nullable();   // fallback to source entry if null
            $table->string('status', 20)->default('planned'); // planned,confirmed,cancelled
            $table->string('reason', 160)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'replacement_date', 'status'], 'tt_repl_date_idx');
            $table->index(['tenant_id', 'timetable_entry_id', 'replacement_date'], 'tt_repl_entry_date_idx');
            $table->index(['tenant_id', 'replacement_enseignant_id', 'replacement_date'], 'tt_repl_teacher_date_idx');
            $table->index(['tenant_id', 'replacement_salle_id', 'replacement_date'], 'tt_repl_room_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_replacements');
        Schema::dropIfExists('timetable_exceptions');
    }
};

