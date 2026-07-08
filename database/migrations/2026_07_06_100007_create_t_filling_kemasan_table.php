<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_filling_kemasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('filling_id')->constrained('t_filling')->cascadeOnDelete();
            $table->foreignId('stock_id')->nullable()->constrained('t_stock');
            $table->string('kemasan_name');
            $table->string('batch_no');
            $table->integer('qty');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_filling_kemasan');
    }
};
