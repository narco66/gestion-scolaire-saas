<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table): void {
            // Drop the global unique index — receipt numbers are per-tenant,
            // so two tenants can legitimately share the same number (e.g. REC-2026-000001).
            $table->dropUnique('receipts_receipt_number_unique');

            // Enforce uniqueness within a single tenant.
            $table->unique(['tenant_id', 'receipt_number'], 'receipts_tenant_receipt_number_unique');

            // Protect the per-tenant sequence counter from duplicates.
            $table->unique(['tenant_id', 'fiscal_year', 'sequence'], 'receipts_tenant_year_sequence_unique');
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table): void {
            $table->dropUnique('receipts_tenant_receipt_number_unique');
            $table->dropUnique('receipts_tenant_year_sequence_unique');
            $table->unique('receipt_number');
        });
    }
};
