<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->string('item_type', 50)->nullable()->after('product_id')
                ->comment('INGREDIENT, PACKAGING, or null=legacy product');
            $table->unsignedBigInteger('item_id')->nullable()->after('item_type');
            $table->index('item_type');
        });
    }

    public function down(): void
    {
        Schema::table('t_purchase_orders_items', function (Blueprint $table) {
            $table->dropIndex(['item_type']);
            $table->dropColumn(['item_type', 'item_id']);
        });
    }
};
