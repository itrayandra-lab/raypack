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
        Schema::table('t_goods_receipts', function (Blueprint $table) {
            // Tambah warehouse_id untuk link ke master warehouse
            $table->unsignedBigInteger('warehouse_id')->nullable()->after('supplier_id');
            
            // Foreign key ke m_warehouse
            $table->foreign('warehouse_id')
                  ->references('id')
                  ->on('m_warehouse')
                  ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_goods_receipts', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropColumn('warehouse_id');
        });
    }
};
