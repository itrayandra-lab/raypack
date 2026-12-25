<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('po_customers', function (Blueprint $t) {
            $t->id();
            $t->string('po_number', 50)->unique();
            $t->string('customer_po_ref', 100);
            $t->foreignId('quotation_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('customer_id')->constrained();
            $t->date('po_date');
            $t->date('expected_delivery_date')->nullable();
            $t->string('attachment_path')->nullable();
            $t->enum('status', ['OPEN', 'PARTIAL_DELIVERED', 'COMPLETED', 'CANCELLED'])->default('OPEN');
            $t->timestamps();
        });

        Schema::create('po_customer_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('po_customer_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->unsignedInteger('qty');
            $t->unsignedInteger('delivered_qty')->default(0);
            $t->decimal('hpp', 15, 2);
            $t->decimal('jis_amount', 15, 2);
            $t->decimal('margin', 15, 2);
            $t->decimal('selling_price', 15, 2);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('po_customer_items');
        Schema::dropIfExists('po_customers');
    }
};
