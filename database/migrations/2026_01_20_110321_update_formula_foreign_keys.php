<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('t_formula', function (Blueprint $table) {
            $table->dropForeign(['formulator_id']);
            $table->dropForeign(['operator_id']);
            
            $table->foreign('formulator_id')->references('id')->on('m_employee')->onDelete('set null');
            $table->foreign('operator_id')->references('id')->on('m_employee')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('t_formula', function (Blueprint $table) {
            $table->dropForeign(['formulator_id']);
            $table->dropForeign(['operator_id']);
            
            $table->foreign('formulator_id')->references('id')->on('m_employee')->onDelete('cascade');
            $table->foreign('operator_id')->references('id')->on('m_employee')->onDelete('cascade');
        });
    }
};