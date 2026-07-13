<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_production', function (Blueprint $table) {
            $table->dropForeign(['check_id']);
            $table->dropForeign(['po_id']);
            $table->dropForeign(['po_item_id']);

            $table->unsignedBigInteger('check_id')->nullable()->change();
            $table->unsignedBigInteger('po_id')->nullable()->change();
            $table->unsignedBigInteger('po_item_id')->nullable()->change();

            $table->foreign('check_id')->references('id')->on('t_ppic_material_check')->onDelete('set null');
            $table->foreign('po_id')->references('id')->on('t_purchase_orders')->onDelete('set null');
            $table->foreign('po_item_id')->references('id')->on('t_purchase_orders_items')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('t_production', function (Blueprint $table) {
            $table->dropForeign(['check_id']);
            $table->dropForeign(['po_id']);
            $table->dropForeign(['po_item_id']);

            $table->unsignedBigInteger('check_id')->nullable(false)->change();
            $table->unsignedBigInteger('po_id')->nullable(false)->change();
            $table->unsignedBigInteger('po_item_id')->nullable(false)->change();

            $table->foreign('check_id')->references('id')->on('t_ppic_material_check')->onDelete('restrict');
            $table->foreign('po_id')->references('id')->on('t_purchase_orders')->onDelete('restrict');
            $table->foreign('po_item_id')->references('id')->on('t_purchase_orders_items')->onDelete('restrict');
        });
    }
};
