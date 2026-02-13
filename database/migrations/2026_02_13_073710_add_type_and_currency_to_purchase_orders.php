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
        Schema::table('t_purchase_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('po_type_id')->nullable()->after('po_number');
            $table->unsignedBigInteger('currency_id')->nullable()->after('grand_total');

            $table->foreign('po_type_id')->references('id')->on('m_attribute');
            $table->foreign('currency_id')->references('id')->on('m_attribute');
        });

        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->decimal('currency_rate', 15, 2)->nullable()->after('price_per_qty');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_purchase_orders', function (Blueprint $table) {
            $table->dropForeign(['po_type_id']);
            $table->dropForeign(['currency_id']);
            $table->dropColumn(['po_type_id', 'currency_id']);
        });

        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->dropColumn('currency_rate');
        });
    }
};
