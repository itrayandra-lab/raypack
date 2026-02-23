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
            $table->string('na_number')->nullable()->after('status_notif')->comment('NA Number for tracking notification');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->dropColumn('na_number');
        });
    }
};
