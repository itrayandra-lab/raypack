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
        Schema::create('m_ingredient_inci_map', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_master_id')->constrained('m_ingredient_master')->onDelete('cascade');
            $table->foreignId('supplier_id')->constrained('m_supplier')->onDelete('cascade');
            $table->string('inci_name');
            $table->decimal('percentage_breakdown', 5, 2);
            $table->foreignId('function_id')->constrained('m_ingredient_function')->onDelete('cascade');
            $table->timestamps();
            
            $table->unique(['ingredient_master_id', 'supplier_id', 'inci_name'], 'ingredient_supplier_inci_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_ingredient_inci_map');
    }
};
