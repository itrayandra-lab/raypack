<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Table already renamed in previous partial run, just add foreign keys
        if (!Schema::hasTable('goods_receipt_items') && Schema::hasTable('t_penerimaan_barang_item')) {
            Schema::rename('t_penerimaan_barang_item', 'goods_receipt_items');
        }

        Schema::table('goods_receipt_items', function (Blueprint $table) {
            $table->foreign('goods_receipt_id')->references('id')->on('goods_receipts')->onDelete('cascade');
            $table->foreign('unit_id')->references('id')->on('m_uom')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('goods_receipt_items', function (Blueprint $table) {
            $table->dropForeign(['goods_receipt_id']);
            $table->dropForeign(['unit_id']);
        });

        Schema::rename('goods_receipt_items', 't_penerimaan_barang_item');
    }
};
