<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_orders', function (Blueprint $t) {
            $t->id();
            $t->string('do_number', 50)->unique();
            $t->foreignId('po_customer_id')->constrained();
            $t->date('delivery_date');
            $t->string('expedition_name', 100)->nullable();
            $t->string('driver_name', 100)->nullable();
            $t->string('vehicle_number', 30)->nullable();
            $t->string('recipient_name', 100)->nullable();
            $t->enum('status', ['DRAFT', 'SHIPPED', 'DELIVERED'])->default('DRAFT');
            $t->timestamps();
        });

        Schema::create('delivery_order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('delivery_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('po_customer_item_id')->constrained();
            $t->unsignedInteger('qty_shipped');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_order_items');
        Schema::dropIfExists('delivery_orders');
    }
};
