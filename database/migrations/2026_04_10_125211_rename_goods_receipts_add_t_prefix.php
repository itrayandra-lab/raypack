<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('goods_receipts', 't_goods_receipts');
        Schema::rename('goods_receipt_items', 't_goods_receipt_items');

        Schema::table('t_goods_receipt_items', function (Blueprint $table) {
            $table->foreign('goods_receipt_id')->references('id')->on('t_goods_receipts')->onDelete('cascade');
            $table->foreign('unit_id')->references('id')->on('m_uom')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('t_goods_receipt_items', function (Blueprint $table) {
            $table->dropForeign(['goods_receipt_id']);
            $table->dropForeign(['unit_id']);
        });

        Schema::rename('t_goods_receipts', 'goods_receipts');
        Schema::rename('t_goods_receipt_items', 'goods_receipt_items');
    }
};
