<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_retur_barang_item', function (Blueprint $table) {
            $table->foreignId('stock_id')->nullable()->after('procurement_order_item_id')
                ->constrained('t_stock')->nullOnDelete()
                ->comment('Stock batch yang diretur');
        });
    }

    public function down(): void
    {
        Schema::table('t_retur_barang_item', function (Blueprint $table) {
            $table->dropForeign(['stock_id']);
            $table->dropColumn('stock_id');
        });
    }
};
