<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('emplois_du_temps', function (Blueprint $table) {
            $table->string('heure_debut', 5)->after('jour');
            $table->string('heure_fin', 5)->after('heure_debut');

        });
    }

    public function down()
    {
        Schema::table('emplois_du_temps', function (Blueprint $table) {
            $table->dropColumn('heure_debut');
            $table->dropColumn('heure_fin');
        });
    }
};
