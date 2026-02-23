<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pre_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('desired_class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('student_last_name', 100);
            $table->string('student_first_name', 100);
            $table->string('gender', 1)->nullable();
            $table->date('birth_date');
            $table->string('birth_place')->nullable();
            $table->string('address')->nullable();
            $table->string('guardian_name', 150);
            $table->string('guardian_phone', 30)->nullable();
            $table->string('guardian_email', 100)->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('notes')->nullable();
            $table->foreignId('enrolled_eleve_id')->nullable()->constrained('eleves')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pre_enrollments');
    }
};
