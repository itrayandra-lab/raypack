<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('m_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('m_brand')->onDelete('cascade');
            $table->foreignId('category_id')->constrained('m_product_category')->onDelete('cascade');
            $table->foreignId('formulation_id')->constrained('t_formula')->onDelete('cascade');
            $table->string('sku_code')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'inactive', 'discontinued', 'menunggu'])->default('menunggu');
            $table->timestamps();
            
            $table->index(['brand_id', 'category_id']);
            $table->index('status');
        });
        
        Schema::create('m_product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('m_products')->onDelete('cascade');
            $table->decimal('netto', 10, 3);
            $table->foreignId('uom_id')->constrained('m_uom')->onDelete('cascade');
            $table->timestamps();
            
            $table->index('product_id');
            $table->unique(['product_id', 'netto', 'uom_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('m_product_variants');
        Schema::dropIfExists('m_products');
    }
};