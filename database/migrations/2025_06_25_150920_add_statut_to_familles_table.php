<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::table('familles', function (Blueprint $table) {
        $table->string('statut')->default('active')->after('code');
    });
}

public function down()
{
    Schema::table('familles', function (Blueprint $table) {
        $table->dropColumn('statut');
    });
}
};
