<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_filling_sampling', function (Blueprint $table) {
            $table->id();
            $table->foreignId('filling_id')->constrained('t_filling')->cascadeOnDelete();
            $table->integer('sample_no');
            $table->decimal('netto_aktual', 12, 3);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_filling_sampling');
    }
};
