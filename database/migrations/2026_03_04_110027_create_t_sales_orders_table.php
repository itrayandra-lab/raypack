<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('t_sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('so_number');
            $table->string('order_number', 10)->nullable()->comment('Sequential number filtered by category and month');
            
            // Foreign Keys ke m_attribute
            $table->foreignId('so_type_id')->nullable()->constrained('m_attribute');
            $table->date('so_date');
            
            // Relasi ke Customer & Company
            $table->foreignId('customer_id')->constrained('m_customer')->onDelete('restrict');
            $table->foreignId('so_source')->nullable()->comment('Company ID')->constrained('m_company')->onDelete('restrict');
            
            // Relasi ke Brand & Supplier
            $table->foreignId('brand_id')->nullable()->constrained('m_brand')->onDelete('set null');
            $table->foreignId('supplier_id')->nullable()->constrained('m_supplier')->onDelete('set null');
            
            // Category & Status
            $table->unsignedBigInteger('so_category')->comment('Attribute ID for SLS_CATEGORY');
            $table->unsignedBigInteger('status_order_id')->comment('Attribute ID for STS_ORDER');
            
            $table->boolean('is_locked')->default(false);
            
            // Kolom ini yang tadi bikin error karena tabel t_sales_order_requests belum ada/selesai
            $table->foreignId('active_request_id')->nullable()
                ->constrained('t_sales_order_requests')
                ->onDelete('set null');
            
            // Financials
            $table->decimal('subtotal', 15, 2)->default(0.00);
            $table->boolean('tax_status')->default(false);
            $table->decimal('tax', 15, 2)->default(0.00);
            $table->decimal('grand_total', 15, 2)->default(0.00);
            
            // Currency & Tracking
            $table->foreignId('currency_id')->nullable()->constrained('m_attribute');
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_sales_orders');
    }
};