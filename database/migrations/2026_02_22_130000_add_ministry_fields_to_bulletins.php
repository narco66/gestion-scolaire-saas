<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bulletins', function (Blueprint $table): void {
            $table->uuid('bulletin_uid')->nullable()->unique()->after('id');
            $table->text('hmac_signature')->nullable()->after('signature');
            $table->foreignId('generated_by_id')->nullable()->constrained('users')->nullOnDelete()->after('hmac_signature');
            $table->timestamp('generated_at')->nullable()->after('generated_by_id');
            $table->string('decision', 30)->nullable()->after('generated_at'); // admis|ajourne|redoublant
        });
    }

    public function down(): void
    {
        Schema::table('bulletins', function (Blueprint $table): void {
            $table->dropForeign(['generated_by_id']);
            $table->dropColumn(['bulletin_uid', 'hmac_signature', 'generated_by_id', 'generated_at', 'decision']);
        });
    }
};
