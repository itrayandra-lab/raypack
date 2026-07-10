<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_production_po_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('production_id');
            $table->unsignedBigInteger('check_id');
            $table->unsignedBigInteger('po_id');
            $table->unsignedBigInteger('po_item_id');
            $table->decimal('qty', 15, 3);
            $table->timestamps();

            $table->foreign('production_id')->references('id')->on('t_production')->onDelete('cascade');
            $table->foreign('check_id')->references('id')->on('t_ppic_material_check')->onDelete('restrict');
            $table->foreign('po_id')->references('id')->on('t_purchase_orders')->onDelete('restrict');
            $table->foreign('po_item_id')->references('id')->on('t_purchase_orders_items')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_production_po_items');
    }
};
