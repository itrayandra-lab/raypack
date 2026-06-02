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
        Schema::create('t_ppic_material_check', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('po_id');
            $table->unsignedBigInteger('po_item_id');
            $table->unsignedBigInteger('formula_id');
            $table->decimal('qty_produksi', 15, 3);
            $table->decimal('netto_produk', 15, 3);
            $table->enum('overhead_type', ['Persentase', 'Nominal', 'None'])->default('None');
            $table->decimal('overhead_value', 10, 3)->default(0);
            $table->decimal('total_produksi', 15, 3);
            $table->unsignedBigInteger('uom_id')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->foreign('po_id', 't_ppic_material_check_po_id_foreign')
                  ->references('id')
                  ->on('t_purchase_orders')
                  ->onDelete('restrict');

            $table->foreign('po_item_id', 't_ppic_material_check_po_item_id_foreign')
                  ->references('id')
                  ->on('t_purchase_orders_items')
                  ->onDelete('restrict');

            $table->foreign('formula_id', 't_ppic_material_check_formula_id_foreign')
                  ->references('id')
                  ->on('t_formula')
                  ->onDelete('restrict');

            $table->foreign('uom_id', 't_ppic_material_check_uom_id_foreign')
                  ->references('id')
                  ->on('m_uom')
                  ->onDelete('set null');

            $table->foreign('created_by', 't_ppic_material_check_created_by_foreign')
                  ->references('id')
                  ->on('users')
                  ->onDelete('restrict');

            // Indexes
            $table->index('po_id');
            $table->index('created_by');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_ppic_material_check');
    }
};
