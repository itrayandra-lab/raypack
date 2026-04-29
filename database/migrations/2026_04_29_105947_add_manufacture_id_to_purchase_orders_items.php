<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->unsignedBigInteger('manufacture_id')->nullable()->after('na_number');
            $table->foreign('manufacture_id')->references('id')->on('m_company')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->dropForeign(['manufacture_id']);
            $table->dropColumn('manufacture_id');
        });
    }
};
