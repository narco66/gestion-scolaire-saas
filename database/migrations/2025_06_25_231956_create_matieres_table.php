<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('matieres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->string('nom', 100);            // Nom de la matière (ex: Mathématiques)
            $table->string('code', 20)->nullable(); // Code de la matière (optionnel)
            $table->text('description')->nullable(); // Description optionnelle
            $table->integer('coefficient')->default(1); // Coefficient ou poids de la matière
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('matieres');
    }
};
