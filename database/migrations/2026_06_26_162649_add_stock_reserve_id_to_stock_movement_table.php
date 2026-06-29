<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_stock_movement', function (Blueprint $table) {
            $table->unsignedBigInteger('stock_reserve_id')->nullable()->after('product_id');
        });
    }

    public function down(): void
    {
        Schema::table('t_stock_movement', function (Blueprint $table) {
            $table->dropColumn('stock_reserve_id');
        });
    }
};
