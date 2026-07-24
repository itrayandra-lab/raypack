<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->enum('status_po_ingredient', ['pending', 'process', 'finish', 'cancel'])
                ->default('pending')
                ->after('status_pembayaran');
            $table->enum('status_po_packaging', ['pending', 'process', 'finish', 'cancel'])
                ->default('pending')
                ->after('status_po_ingredient');
        });
    }

    public function down(): void
    {
        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->dropColumn(['status_po_ingredient', 'status_po_packaging']);
        });
    }
};
