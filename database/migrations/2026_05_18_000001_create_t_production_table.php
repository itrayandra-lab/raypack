<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_production', function (Blueprint $table) {
            $table->id();
            $table->string('production_no');
            $table->date('production_date');
            $table->unsignedBigInteger('check_id');
            $table->unsignedBigInteger('po_id');
            $table->unsignedBigInteger('po_item_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('formula_id');
            $table->decimal('netto', 15, 3);
            $table->unsignedBigInteger('uom_id')->nullable();
            $table->integer('qty_po');
            $table->decimal('qty_production', 15, 3);
            $table->decimal('total_production', 15, 3);
            $table->decimal('total_lot', 10, 2);
            $table->unsignedBigInteger('machine_id');
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->enum('status', ['planned', 'in_progress', 'completed', 'cancelled'])->default('planned');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->foreign('check_id')->references('id')->on('t_ppic_material_check')->onDelete('restrict');
            $table->foreign('po_id')->references('id')->on('t_purchase_orders')->onDelete('restrict');
            $table->foreign('po_item_id')->references('id')->on('t_purchase_orders_items')->onDelete('restrict');
            $table->foreign('product_id')->references('id')->on('m_products')->onDelete('restrict');
            $table->foreign('formula_id')->references('id')->on('t_formula')->onDelete('restrict');
            $table->foreign('uom_id')->references('id')->on('m_uom')->onDelete('set null');
            $table->foreign('machine_id')->references('id')->on('m_resource_machine')->onDelete('restrict');
            $table->foreign('warehouse_id')->references('id')->on('m_warehouse')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_production');
    }
};
