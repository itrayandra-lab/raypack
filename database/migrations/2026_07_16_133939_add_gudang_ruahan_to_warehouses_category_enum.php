<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE t_stock MODIFY COLUMN warehouses_category ENUM(
            'Gudang Bahan Baku',
            'Gudang Bahan Pengemas',
            'Gudang Produk Jadi',
            'Gudang Ruahan'
        ) DEFAULT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE t_stock MODIFY COLUMN warehouses_category ENUM(
            'Gudang Bahan Baku',
            'Gudang Bahan Pengemas',
            'Gudang Produk Jadi'
        ) DEFAULT NULL");
    }
};
