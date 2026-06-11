<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_ppic_packaging_check', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('po_id');
            $table->unsignedBigInteger('po_item_id');
            $table->decimal('qty_produksi', 15, 3);
            $table->decimal('netto_produk', 15, 3);
            $table->enum('overhead_type', ['Persentase', 'Nominal', 'None'])->default('None');
            $table->decimal('overhead_value', 10, 3)->default(0);
            $table->decimal('total_produksi', 15, 3);
            $table->unsignedBigInteger('uom_id')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->foreign('po_id', 't_ppic_packaging_check_po_id_foreign')
                  ->references('id')->on('t_purchase_orders')->onDelete('restrict');
            $table->foreign('po_item_id', 't_ppic_packaging_check_po_item_id_foreign')
                  ->references('id')->on('t_purchase_orders_items')->onDelete('restrict');
            $table->foreign('uom_id', 't_ppic_packaging_check_uom_id_foreign')
                  ->references('id')->on('m_uom')->onDelete('set null');
            $table->foreign('created_by', 't_ppic_packaging_check_created_by_foreign')
                  ->references('id')->on('users')->onDelete('restrict');

            $table->index('po_id');
            $table->index('created_by');
            $table->index('created_at');
        });

        Schema::create('t_ppic_packaging_check_detail', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('check_id');
            $table->unsignedBigInteger('packaging_type_id');
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->decimal('qty_kebutuhan', 15, 3);
            $table->enum('status_ketersediaan', ['CUKUP', 'KURANG']);
            $table->decimal('selisih_kekurangan', 15, 3)->default(0);
            $table->unsignedBigInteger('stock_reserve_id')->nullable();
            $table->unsignedBigInteger('pr_item_id')->nullable();
            $table->timestamps();

            $table->foreign('check_id', 't_ppic_packaging_check_detail_check_id_foreign')
                  ->references('id')->on('t_ppic_packaging_check')->onDelete('cascade');
            $table->foreign('packaging_type_id', 't_ppic_packaging_check_detail_packaging_type_id_foreign')
                  ->references('id')->on('m_packaging_type')->onDelete('restrict');
            $table->foreign('supplier_id', 't_ppic_packaging_check_detail_supplier_id_foreign')
                  ->references('id')->on('m_supplier')->onDelete('set null');
            $table->foreign('stock_reserve_id', 't_ppic_packaging_check_detail_stock_reserve_id_foreign')
                  ->references('id')->on('t_stock_reserve')->onDelete('set null');
            $table->foreign('pr_item_id', 't_ppic_packaging_check_detail_pr_item_id_foreign')
                  ->references('id')->on('t_purchase_request_item')->onDelete('set null');

            $table->index('check_id');
            $table->index('packaging_type_id');
            $table->index('status_ketersediaan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_ppic_packaging_check_detail');
        Schema::dropIfExists('t_ppic_packaging_check');
    }
};
