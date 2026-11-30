<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_delivery_note_item', function (Blueprint $table) {
            $table->unsignedBigInteger('po_item_id')->nullable()->after('item_id')
                ->comment('FK ke t_purchase_orders_items (baris PO asal item SJ)');
            $table->foreign('po_item_id', 't_delivery_note_item_po_item_id_foreign')
                ->references('id')->on('t_purchase_orders_items')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('t_delivery_note_item', function (Blueprint $table) {
            $table->dropForeign('t_delivery_note_item_po_item_id_foreign');
            $table->dropColumn('po_item_id');
        });
    }
};
