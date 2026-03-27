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
        Schema::create('t_sales_order_items', function (Blueprint $table) {
            $table->id();
            
            // Relasi ke tabel induk t_sales_orders
            $table->foreignId('sales_order_id')
                ->constrained('t_sales_orders')
                ->onDelete('cascade');
            
            // Relasi ke Produk
            $table->foreignId('product_id')
                ->nullable()
                ->constrained('m_products')
                ->onDelete('restrict');
            
            $table->decimal('netto', 15, 3)->nullable();
            
            // Relasi ke Satuan (UOM)
            $table->foreignId('uom_id')
                ->nullable()
                ->constrained('m_uom')
                ->onDelete('restrict');
            
            // Relasi ke Formula
            $table->foreignId('formula_id')
                ->nullable()
                ->constrained('t_formula')
                ->onDelete('restrict');
            
            $table->text('description')->nullable();
            $table->integer('qty')->default(0);
            $table->decimal('price_per_qty', 15, 2)->default(0.00);
            $table->decimal('currency_rate', 15, 2)->nullable();
            $table->text('notes')->nullable();
            
            // Status & Tracking
            $table->string('status_notif', 100)->nullable();
            $table->string('status_verif', 100)->nullable()->comment('Status Verifikasi Formulasi');
            $table->string('na_number', 255)->nullable()->comment('NA Number for tracking notification');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_sales_order_items');
    }
};