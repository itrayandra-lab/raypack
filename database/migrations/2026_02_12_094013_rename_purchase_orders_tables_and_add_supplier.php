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
        Schema::rename('purchase_orders', 't_purchase_orders');
        Schema::rename('purchase_orders_items', 't_purchase_orders_items');

        Schema::table('t_purchase_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('supplier_id')->nullable()->after('brand_id');
            // Assuming m_supplier exists as per user request
            $table->foreign('supplier_id')->references('id')->on('m_supplier')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_purchase_orders', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
            $table->dropColumn('supplier_id');
        });

        Schema::rename('t_purchase_orders_items', 'purchase_orders_items');
        Schema::rename('t_purchase_orders', 'purchase_orders');
    }
};
