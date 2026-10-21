<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->unsignedBigInteger('brand_id')->nullable()->after('product_id');
            $table->index('brand_id', 't_purchase_orders_items_brand_id_index');
        });

        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->foreign('brand_id', 't_purchase_orders_items_brand_id_foreign')
                ->references('id')
                ->on('m_brand')
                ->onDelete('set null');
        });

        // Isi brand item dari brand produk. Untuk item non-produk
        // (bahan baku/kemasan), fallback ke brand header PO.
        DB::table('t_purchase_orders_items')
            ->whereNull('brand_id')
            ->whereNotNull('product_id')
            ->update([
                'brand_id' => DB::raw('(SELECT brand_id FROM m_products WHERE m_products.id = t_purchase_orders_items.product_id)'),
            ]);

        DB::table('t_purchase_orders_items')
            ->whereNull('brand_id')
            ->update([
                'brand_id' => DB::raw('(SELECT brand_id FROM t_purchase_orders WHERE t_purchase_orders.id = t_purchase_orders_items.purchase_orders_id)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->dropForeign('t_purchase_orders_items_brand_id_foreign');
            $table->dropIndex('t_purchase_orders_items_brand_id_index');
            $table->dropColumn('brand_id');
        });
    }
};
