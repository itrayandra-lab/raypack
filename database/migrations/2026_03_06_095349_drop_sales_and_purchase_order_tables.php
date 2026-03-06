<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        
        // Drop tables in any order (foreign key checks disabled)
        Schema::dropIfExists('t_sales_order_requests');
        Schema::dropIfExists('t_sales_order_items');
        Schema::dropIfExists('t_sales_orders');
        Schema::dropIfExists('t_purchase_orders_items');
        Schema::dropIfExists('t_purchase_orders');
        
        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Note: This migration is destructive and cannot be fully reversed
        // You would need to recreate the tables from their original migrations
        // if you need to rollback
    }
};
