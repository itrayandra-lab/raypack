<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_goods_receipts', function (Blueprint $table) {
            // Link ke PO (nullable karena ada penerimaan tanpa PO)
            $table->unsignedBigInteger('procurement_order_id')->nullable()->after('id');
            $table->foreign('procurement_order_id')->references('id')->on('t_procurement_order')->nullOnDelete();
        });

        // Tambah procurement_order_item_id di items supaya bisa tracking per item PO
        Schema::table('t_goods_receipt_items', function (Blueprint $table) {
            $table->unsignedBigInteger('procurement_order_item_id')->nullable()->after('goods_receipt_id');
            $table->foreign('procurement_order_item_id')->references('id')->on('t_procurement_order_item')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('t_goods_receipt_items', function (Blueprint $table) {
            $table->dropForeign(['procurement_order_item_id']);
            $table->dropColumn('procurement_order_item_id');
        });
        Schema::table('t_goods_receipts', function (Blueprint $table) {
            $table->dropForeign(['procurement_order_id']);
            $table->dropColumn('procurement_order_id');
        });
    }
};
