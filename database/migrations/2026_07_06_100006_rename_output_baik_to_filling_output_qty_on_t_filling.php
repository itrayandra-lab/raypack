<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('t_filling', function (Blueprint $table) {
            $table->renameColumn('output_baik', 'filling_output_qty');
        });
    }

    public function down()
    {
        Schema::table('t_filling', function (Blueprint $table) {
            $table->renameColumn('filling_output_qty', 'output_baik');
        });
    }
};
