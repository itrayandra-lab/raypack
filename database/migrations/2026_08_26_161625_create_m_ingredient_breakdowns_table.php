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
        Schema::create('m_ingredient_breakdowns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_ingredient_id')->constrained('m_ingredients_technical')->cascadeOnDelete();
            $table->foreignId('child_ingredient_id')->constrained('m_ingredients_technical')->cascadeOnDelete();
            $table->decimal('percentage', 20, 12)->default(0);
            $table->timestamps();

            $table->unique(['parent_ingredient_id', 'child_ingredient_id'], 'uq_ingredient_breakdown_pair');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_ingredient_breakdowns');
    }
};
