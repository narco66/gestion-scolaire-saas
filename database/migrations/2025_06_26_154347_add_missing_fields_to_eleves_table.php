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
        Schema::table('eleves', function (Blueprint $table) {
            $table->string('matricule', 20)->unique()->after('id');
            $table->string('sexe', 1)->after('prenom')->nullable();
            $table->string('lieu_naissance')->after('date_naissance')->nullable();
            $table->string('telephone', 30)->after('adresse')->nullable();
            $table->string('email')->after('telephone')->nullable();
            $table->string('photo')->after('email')->nullable();
        });
    }

    public function down()
    {
        Schema::table('eleves', function (Blueprint $table) {
            $table->dropColumn('matricule');
            $table->dropColumn('sexe');
            $table->dropColumn('lieu_naissance');
            $table->dropColumn('telephone');
            $table->dropColumn('email');
            $table->dropColumn('photo');
        });
    }
};
