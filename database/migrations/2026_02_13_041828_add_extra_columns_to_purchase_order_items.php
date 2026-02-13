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
        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->decimal('netto', 15, 3)->nullable()->after('product_id');
            $table->unsignedBigInteger('uom_id')->nullable()->after('netto');
            $table->unsignedBigInteger('formula_id')->nullable()->after('uom_id');

            $table->foreign('uom_id')->references('id')->on('m_uom')->onDelete('restrict');
            $table->foreign('formula_id')->references('id')->on('t_formula')->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->dropForeign(['uom_id']);
            $table->dropForeign(['formula_id']);
            $table->dropColumn(['netto', 'uom_id', 'formula_id']);
        });
    }
};
