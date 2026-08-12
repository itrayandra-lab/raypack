<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('t_filling', function (Blueprint $table) {
            $table->string('metode_ukur')->nullable()->default(null)->change();
        });
    }

    public function down()
    {
        Schema::table('t_filling', function (Blueprint $table) {
            $table->string('metode_ukur')->default('ml')->change();
        });
    }
};
