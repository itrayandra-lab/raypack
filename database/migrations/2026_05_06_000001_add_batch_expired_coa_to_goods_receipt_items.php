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
        Schema::table('t_goods_receipt_items', function (Blueprint $table) {
            // Batch number untuk tracking stok
            $table->string('batch_number', 50)->nullable()->after('procurement_order_item_id');
            
            // Expired date produk
            $table->date('expired_date')->nullable()->after('batch_number');
            
            // File COA (Certificate of Analysis) - pisah dari attachment
            $table->string('coa_file')->nullable()->after('attachment');
            
            // Index untuk batch number
            $table->index('batch_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_goods_receipt_items', function (Blueprint $table) {
            $table->dropIndex(['batch_number']);
            $table->dropColumn(['batch_number', 'expired_date', 'coa_file']);
        });
    }
};
