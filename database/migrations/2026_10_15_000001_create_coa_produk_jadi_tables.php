<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_coa_produk_jadi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_item_id')->unique()->constrained('t_production_items');
            $table->foreignId('product_id')->nullable()->constrained('m_products')->nullOnDelete();
            $table->string('brand_name')->nullable();
            $table->string('product_name');
            $table->date('manufacturing_date');
            $table->string('batch_number')->unique();
            $table->string('lot_number')->nullable();
            $table->decimal('batch_quantity', 15, 3)->nullable();
            $table->string('uom')->nullable();
            $table->date('exp_date')->nullable();
            $table->date('filling_date');
            $table->timestamps();
        });

        Schema::create('t_coa_produk_jadi_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coa_produk_jadi_id')->constrained('t_coa_produk_jadi')->cascadeOnDelete();
            $table->string('section', 30);
            $table->string('parameter', 100);
            $table->string('specification')->nullable();
            $table->string('result')->nullable();
            $table->string('remarks')->nullable();
            $table->timestamps();

            $table->unique(['coa_produk_jadi_id', 'section', 'parameter'], 'coa_produk_jadi_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_coa_produk_jadi_items');
        Schema::dropIfExists('t_coa_produk_jadi');
    }
};
