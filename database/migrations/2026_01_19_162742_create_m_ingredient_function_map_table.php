<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('m_ingredient_function_map', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained('m_ingredients_technical')->onDelete('cascade');
            $table->foreignId('function_id')->constrained('m_ingredient_function')->onDelete('cascade');
            $table->timestamps();
            
            $table->unique(['ingredient_id', 'function_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_ingredient_function_map');
    }
};
