<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->string('no_halal', 100)->nullable()->after('na_number');
            $table->string('no_kemenkes', 100)->nullable()->after('no_halal');
            $table->string('status_pembayaran', 50)->nullable()->after('no_kemenkes'); // sudah/belum
            $table->string('status_harga', 50)->nullable()->after('status_pembayaran'); // acc/belum
        });
    }

    public function down(): void
    {
        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->dropColumn(['no_halal', 'no_kemenkes', 'status_pembayaran', 'status_harga']);
        });
    }
};
