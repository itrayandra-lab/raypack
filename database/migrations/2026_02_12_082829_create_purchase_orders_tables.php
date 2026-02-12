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
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_number');
            $table->date('po_date');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('po_source')->nullable()->comment('Company ID');
            $table->unsignedBigInteger('po_category')->comment('Attribute ID for SLS_CATEGORY');
            $table->unsignedBigInteger('status')->comment('Attribute ID for STS_ORDER');
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->boolean('tax_status')->default(false);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('m_customer')->onDelete('restrict');
            $table->foreign('po_source')->references('id')->on('m_company')->onDelete('restrict');
            // Assuming attributes are in m_attribute. If not, remove foreign key or adjust.
            // Based on user prompt "dropdown dari group_id", it's likely storing Attribute ID.
            // $table->foreign('po_category')->references('id')->on('m_attribute');
            // $table->foreign('status')->references('id')->on('m_attribute');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('purchase_orders_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_orders_id');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->text('description')->nullable();
            $table->integer('qty')->default(0);
            $table->decimal('price_per_qty', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('purchase_orders_id')->references('id')->on('purchase_orders')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('m_products')->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_orders_items');
        Schema::dropIfExists('purchase_orders');
    }
};
