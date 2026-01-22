<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('t_formula', function (Blueprint $table) {
            $table->unsignedBigInteger('formulator_id')->nullable()->change();
            $table->unsignedBigInteger('operator_id')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('t_formula', function (Blueprint $table) {
            $table->unsignedBigInteger('formulator_id')->nullable(false)->change();
            $table->unsignedBigInteger('operator_id')->nullable(false)->change();
        });
    }
};