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
        // Drop foreign key constraint first
        Schema::table('t_purchase_orders', function (Blueprint $table) {
            $table->dropForeign(['active_request_id']);
            $table->dropColumn('active_request_id');
        });

        // Drop existing purchase orders tables
        Schema::dropIfExists('t_purchase_order_requests');
        Schema::dropIfExists('t_purchase_orders_items');
        Schema::dropIfExists('t_purchase_orders');

        // Create simplified t_purchase_orders table
        Schema::create('t_purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_number')->unique();
            $table->date('po_date');
            $table->foreignId('customer_id')->constrained('m_customer'); // Client
            $table->foreignId('po_category')->constrained('m_attribute'); // SLS_CATEGORY
            $table->foreignId('status_order_id')->constrained('m_attribute'); // STS_ORDER
            
            // Financial Total
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0); // PPN Amount
            $table->decimal('grand_total', 15, 2)->default(0); // Amount Total 
            
            $table->boolean('is_locked')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        // Create simplified t_purchase_orders_items table
        Schema::create('t_purchase_orders_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('t_purchase_orders')->onDelete('cascade');
            $table->text('description'); // Service description
            $table->integer('qty')->default(1);
            $table->decimal('price_per_qty', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_purchase_orders_items');
        Schema::dropIfExists('t_purchase_orders');
    }
};
