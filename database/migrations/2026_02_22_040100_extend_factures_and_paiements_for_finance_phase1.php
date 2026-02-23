<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('factures', function (Blueprint $table): void {
            if (! Schema::hasColumn('factures', 'school_year_id')) {
                $table->foreignId('school_year_id')->nullable()->after('eleve_id')
                    ->constrained('school_years')->nullOnDelete();
            }

            if (! Schema::hasColumn('factures', 'academic_period_id')) {
                $table->foreignId('academic_period_id')->nullable()->after('school_year_id')
                    ->constrained('academic_periods')->nullOnDelete();
            }
        });

        Schema::table('paiements', function (Blueprint $table): void {
            if (! Schema::hasColumn('paiements', 'received_by_user_id')) {
                $table->foreignId('received_by_user_id')->nullable()->after('facture_id')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('paiements', 'payer_name')) {
                $table->string('payer_name')->nullable()->after('montant');
            }
            if (! Schema::hasColumn('paiements', 'transaction_reference')) {
                $table->string('transaction_reference', 120)->nullable()->after('mode');
            }
            if (! Schema::hasColumn('paiements', 'notes')) {
                $table->text('notes')->nullable()->after('statut');
            }
            if (! Schema::hasColumn('paiements', 'support_path')) {
                $table->string('support_path')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('paiements', 'receipt_generated_at')) {
                $table->timestamp('receipt_generated_at')->nullable()->after('support_path');
            }
            if (! Schema::hasColumn('paiements', 'reversal_payment_id')) {
                $table->foreignId('reversal_payment_id')->nullable()->after('receipt_generated_at')
                    ->constrained('paiements')->nullOnDelete();
            }
            if (! Schema::hasColumn('paiements', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('reversal_payment_id');
            }
            if (! Schema::hasColumn('paiements', 'cancelled_by_user_id')) {
                $table->foreignId('cancelled_by_user_id')->nullable()->after('cancelled_at')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('paiements', 'cancellation_reason')) {
                $table->text('cancellation_reason')->nullable()->after('cancelled_by_user_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table): void {
            foreach ([
                'cancelled_by_user_id',
                'reversal_payment_id',
                'received_by_user_id',
            ] as $foreignColumn) {
                if (Schema::hasColumn('paiements', $foreignColumn)) {
                    $table->dropConstrainedForeignId($foreignColumn);
                }
            }

            foreach ([
                'cancellation_reason',
                'cancelled_at',
                'receipt_generated_at',
                'support_path',
                'notes',
                'transaction_reference',
                'payer_name',
            ] as $column) {
                if (Schema::hasColumn('paiements', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('factures', function (Blueprint $table): void {
            foreach (['academic_period_id', 'school_year_id'] as $foreignColumn) {
                if (Schema::hasColumn('factures', $foreignColumn)) {
                    $table->dropConstrainedForeignId($foreignColumn);
                }
            }
        });
    }
};
