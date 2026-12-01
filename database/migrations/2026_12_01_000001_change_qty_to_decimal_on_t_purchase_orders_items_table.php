<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Qty PO item sebelumnya integer sehingga tidak bisa menampung nilai
     * desimal seperti 0,50. Ubah ke decimal(15,3) agar qty bahan baku
     * (kg, liter, dsb.) bisa disimpan dengan pecahan.
     */
    public function up(): void
    {
        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->decimal('qty', 15, 3)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->integer('qty')->default(0)->change();
        });
    }
};
