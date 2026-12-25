<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('po_suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('po_supplier_number', 50)->unique();
            $t->foreignId('po_customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('supplier_id')->constrained();
            $t->date('po_date');
            $t->date('eta_date')->nullable();
            $t->decimal('exchange_rate', 15, 4)->default(1);
            $t->decimal('freight_cost', 15, 2)->default(0);
            $t->decimal('import_duty', 15, 2)->default(0);
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->enum('status', ['DRAFT', 'ORDERED', 'RECEIVED', 'CANCELLED'])->default('DRAFT');
            $t->timestamps();
        });

        Schema::create('po_supplier_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('po_supplier_id')->constrained()->cascadeOnDelete();
            $t->foreignId('po_customer_item_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->unsignedInteger('qty');
            $t->decimal('unit_cost', 15, 2);
            $t->decimal('subtotal', 15, 2);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('po_supplier_items');
        Schema::dropIfExists('po_suppliers');
    }
};
