<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_procurement_order', function (Blueprint $table) {
            $table->id();
            $table->string('po_number', 50)->unique();
            $table->date('po_date');
            $table->foreignId('supplier_id')->constrained('m_supplier')->restrictOnDelete();
            $table->string('currency', 10)->default('IDR');
            $table->decimal('exchange_rate', 15, 4)->default(1);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->enum('status', ['Draft', 'Sent', 'Open', 'Closed', 'Cancelled'])->default('Draft');
            $table->string('payment_terms', 100)->nullable();
            $table->text('delivery_address')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('t_procurement_order_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_order_id')->constrained('t_procurement_order')->cascadeOnDelete();
            $table->foreignId('purchase_request_item_id')->nullable()->constrained('t_purchase_request_item')->nullOnDelete();
            $table->string('item_type', 50);           // INGREDIENT, PACKAGING, OTHER
            $table->unsignedBigInteger('item_id')->nullable();
            $table->string('item_name', 255)->nullable();
            $table->decimal('quantity', 15, 4);        // qty yang dipesan
            $table->decimal('qty_received', 15, 4)->default(0); // dari GRN
            $table->foreignId('uom_id')->constrained('m_uom')->restrictOnDelete();
            $table->decimal('unit_price', 15, 4)->default(0);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('tax_percent', 5, 2)->default(0);
            $table->decimal('total_price', 15, 2)->default(0);
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_procurement_order_item');
        Schema::dropIfExists('t_procurement_order');
    }
};
