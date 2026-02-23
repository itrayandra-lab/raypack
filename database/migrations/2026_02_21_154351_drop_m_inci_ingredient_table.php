<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('m_inci_ingredient');
    }

    public function down(): void
    {
        Schema::create('m_inci_ingredient', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_m_ingredient_master');
            $table->unsignedBigInteger('id_m_ingredient_inci_map');
            $table->timestamps();

            $table->foreign('id_m_ingredient_master')->references('id')->on('m_ingredient_master')->onDelete('cascade');
            $table->foreign('id_m_ingredient_inci_map')->references('id')->on('m_ingredient_inci_map')->onDelete('cascade');
        });
    }
};
