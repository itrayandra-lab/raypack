<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_inci_ingredient', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_m_ingredient_inci_map')->constrained('m_ingredient_inci_map')->onDelete('cascade');
            $table->foreignId('id_m_ingredient_master')->constrained('m_ingredient_master')->onDelete('cascade');
            $table->timestamps();
            
            $table->unique(['id_m_ingredient_inci_map', 'id_m_ingredient_master'], 'inci_ingredient_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_inci_ingredient');
    }
};
