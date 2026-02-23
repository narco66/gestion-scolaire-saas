<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name', 120);
            $table->string('kind', 30)->default('frais_scolaires'); // frais_scolaires, frais_examens, frais_particuliers
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'kind', 'is_active']);
        });

        Schema::create('fee_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_category_id')->constrained('fee_categories')->cascadeOnDelete();
            $table->foreignId('school_year_id')->nullable()->constrained('school_years')->nullOnDelete();
            $table->foreignId('academic_period_id')->nullable()->constrained('academic_periods')->nullOnDelete();
            $table->foreignId('classe_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('billing_frequency', 20)->default('one_shot'); // one_shot, monthly, trimester, annual
            $table->decimal('amount', 12, 2);
            $table->unsignedInteger('version')->default(1);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('meta')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'school_year_id', 'academic_period_id']);
            $table->index(['tenant_id', 'classe_id', 'fee_category_id']);
            $table->index(['fee_category_id', 'version']);
        });

        Schema::create('invoice_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facture_id')->constrained('factures')->cascadeOnDelete();
            $table->foreignId('fee_category_id')->nullable()->constrained('fee_categories')->nullOnDelete();
            $table->foreignId('fee_schedule_id')->nullable()->constrained('fee_schedules')->nullOnDelete();
            $table->string('label', 255);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('allocated_amount', 12, 2)->default(0);
            $table->foreignId('school_year_id')->nullable()->constrained('school_years')->nullOnDelete();
            $table->foreignId('academic_period_id')->nullable()->constrained('academic_periods')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['facture_id', 'fee_category_id']);
            $table->index(['tenant_id', 'school_year_id', 'academic_period_id']);
        });

        Schema::create('payment_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paiement_id')->constrained('paiements')->cascadeOnDelete();
            $table->foreignId('facture_id')->constrained('factures')->cascadeOnDelete();
            $table->foreignId('invoice_item_id')->nullable()->constrained('invoice_items')->nullOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('allocation_type', 20)->default('invoice'); // invoice, invoice_item, credit_use
            $table->unsignedInteger('sequence')->default(1);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['paiement_id', 'sequence']);
            $table->index(['facture_id', 'invoice_item_id']);
            $table->index(['tenant_id', 'eleve_id']);
        });

        Schema::create('student_credits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('paiement_id')->nullable()->constrained('paiements')->nullOnDelete();
            $table->foreignId('payment_allocation_id')->nullable()->constrained('payment_allocations')->nullOnDelete();
            $table->foreignId('receipt_id')->nullable()->nullOnDelete();
            $table->enum('direction', ['credit', 'debit']);
            $table->decimal('amount', 12, 2);
            $table->decimal('balance_after', 12, 2)->default(0);
            $table->string('status', 20)->default('active');
            $table->foreignId('fee_category_id')->nullable()->constrained('fee_categories')->nullOnDelete();
            $table->string('assignment_mode', 30)->default('unassigned'); // unassigned, next_due, manual_category
            $table->text('note')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'eleve_id', 'created_at']);
            $table->index(['eleve_id', 'status']);
        });

        Schema::create('receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paiement_id')->unique()->constrained('paiements')->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('facture_id')->nullable()->constrained('factures')->nullOnDelete();
            $table->foreignId('issued_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('receipt_number', 32)->unique();
            $table->unsignedSmallInteger('fiscal_year');
            $table->unsignedInteger('sequence');
            $table->timestamp('issued_at');
            $table->string('status', 20)->default('VALIDE'); // VALIDE, ANNULE
            $table->string('payer_name')->nullable();
            $table->string('payment_mode', 30)->nullable();
            $table->string('payment_reference', 120)->nullable();
            $table->decimal('amount_paid', 12, 2);
            $table->decimal('allocated_amount', 12, 2)->default(0);
            $table->decimal('credit_amount', 12, 2)->default(0);
            $table->decimal('remaining_balance_after', 12, 2)->default(0);
            $table->string('verification_code', 64)->nullable()->unique();
            $table->string('hash', 128)->nullable();
            $table->string('pdf_path')->nullable();
            $table->json('snapshot')->nullable();
            $table->foreignId('reversal_receipt_id')->nullable()->constrained('receipts')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'fiscal_year', 'sequence']);
            $table->index(['tenant_id', 'eleve_id', 'issued_at']);
            $table->index(['tenant_id', 'status']);
        });

        Schema::table('student_credits', function (Blueprint $table): void {
            $table->foreign('receipt_id')->references('id')->on('receipts')->nullOnDelete();
        });

        Schema::create('ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->date('entry_date');
            $table->string('entry_type', 30); // payment, receipt, reversal, credit
            $table->string('account_code', 50);
            $table->string('account_label', 120);
            $table->decimal('debit', 12, 2)->default(0);
            $table->decimal('credit', 12, 2)->default(0);
            $table->string('reference_type', 80)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('document_number', 60)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('eleve_id')->nullable()->constrained('eleves')->nullOnDelete();
            $table->foreignId('facture_id')->nullable()->constrained('factures')->nullOnDelete();
            $table->foreignId('paiement_id')->nullable()->constrained('paiements')->nullOnDelete();
            $table->foreignId('receipt_id')->nullable()->constrained('receipts')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'entry_date']);
            $table->index(['tenant_id', 'entry_type']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('student_credits');
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('fee_schedules');
        Schema::dropIfExists('fee_categories');
    }
};
