<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('t_stock')
            ->where('warehouses_category', 'Gudang Produk Jadi')
            ->where('item_type', 'ProductionItem')
            ->update(['item_type' => 'FinishGoodItem']);
    }

    public function down(): void
    {
        DB::table('t_stock')
            ->where('warehouses_category', 'Gudang Produk Jadi')
            ->where('item_type', 'FinishGoodItem')
            ->update(['item_type' => 'ProductionItem']);
    }
};
