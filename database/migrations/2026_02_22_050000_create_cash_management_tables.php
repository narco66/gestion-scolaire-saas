<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cashboxes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name', 120);
            $table->string('currency', 10)->default('XOF');
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->decimal('current_balance', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'is_active', 'is_default']);
        });

        Schema::create('bank_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('bank_name', 120);
            $table->string('account_name', 120);
            $table->string('account_number', 80);
            $table->string('currency', 10)->default('XOF');
            $table->decimal('current_balance', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'is_active', 'is_default']);
        });

        Schema::create('cash_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cashbox_id')->nullable()->constrained('cashboxes')->nullOnDelete();
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->string('movement_type', 30); // encaissement, decaissement, transfert_entree, transfert_sortie
            $table->string('source_type', 80)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('XOF');
            $table->date('movement_date');
            $table->string('reference', 120)->nullable();
            $table->string('status', 20)->default('valide');
            $table->text('description')->nullable();
            $table->foreignId('eleve_id')->nullable()->constrained('eleves')->nullOnDelete();
            $table->foreignId('facture_id')->nullable()->constrained('factures')->nullOnDelete();
            $table->foreignId('paiement_id')->nullable()->constrained('paiements')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'movement_date']);
            $table->index(['tenant_id', 'movement_type']);
            $table->index(['source_type', 'source_id']);
        });

        Schema::table('paiements', function (Blueprint $table): void {
            if (! Schema::hasColumn('paiements', 'cashbox_id')) {
                $table->foreignId('cashbox_id')->nullable()->after('received_by_user_id')
                    ->constrained('cashboxes')->nullOnDelete();
            }
            if (! Schema::hasColumn('paiements', 'bank_account_id')) {
                $table->foreignId('bank_account_id')->nullable()->after('cashbox_id')
                    ->constrained('bank_accounts')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table): void {
            foreach (['bank_account_id', 'cashbox_id'] as $column) {
                if (Schema::hasColumn('paiements', $column)) {
                    $table->dropConstrainedForeignId($column);
                }
            }
        });

        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('bank_accounts');
        Schema::dropIfExists('cashboxes');
    }
};

