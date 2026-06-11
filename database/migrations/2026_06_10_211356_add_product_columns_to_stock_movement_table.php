<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_stock_movement', function (Blueprint $table) {
            $table->string('referensi_product')->nullable()->after('reference_no');
            $table->unsignedBigInteger('product_id')->nullable()->after('referensi_product');
        });
    }

    public function down(): void
    {
        Schema::table('t_stock_movement', function (Blueprint $table) {
            $table->dropColumn(['referensi_product', 'product_id']);
        });
    }
};
