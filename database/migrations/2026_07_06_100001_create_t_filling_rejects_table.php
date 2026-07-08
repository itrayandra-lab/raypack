<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_filling_rejects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('filling_id')->constrained('t_filling')->cascadeOnDelete();
            $table->string('kemasan_name');
            $table->integer('qty');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_filling_rejects');
    }
};
