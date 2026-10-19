<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_sekunder_boxes', function (Blueprint $table) {
            $table->foreignId('stock_id')->nullable()->after('production_item_id')->constrained('t_stock');
        });

        // Tautkan dus lama (diterima/dikeluarkan) ke stok FG; draft/dikirim tetap NULL
        DB::statement("
            UPDATE t_sekunder_boxes b
            JOIN t_stock s
              ON s.item_id = b.production_item_id
             AND s.item_type = 'FinishGoodItem'
             AND s.warehouses_category = 'Gudang Produk Jadi'
             AND s.deleted_at IS NULL
            SET b.stock_id = s.id
            WHERE b.stock_id IS NULL
              AND b.status_gudang IN ('diterima', 'dikeluarkan')
        ");

        // Konversi t_stock.item_id stok FG: production item id -> product id (m_products).
        DB::statement("
            UPDATE t_stock s
            JOIN t_production_items pi ON pi.id = s.item_id
            JOIN t_production p ON p.id = pi.production_id
            SET s.item_id = p.product_id
            WHERE s.item_type = 'FinishGoodItem'
              AND s.warehouses_category = 'Gudang Produk Jadi'
              AND s.deleted_at IS NULL
        ");
    }

    public function down(): void
    {
        // Balikkan item_id stok FG ke id production item lewat tautan dus.
        DB::statement("
            UPDATE t_stock s
            JOIN t_sekunder_boxes b ON b.stock_id = s.id
            SET s.item_id = b.production_item_id
            WHERE s.item_type = 'FinishGoodItem'
              AND s.warehouses_category = 'Gudang Produk Jadi'
        ");

        Schema::table('t_sekunder_boxes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stock_id');
        });
    }
};
