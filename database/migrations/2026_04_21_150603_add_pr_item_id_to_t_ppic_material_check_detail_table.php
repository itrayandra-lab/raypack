<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_ppic_material_check_detail', function (Blueprint $table) {
            $table->unsignedBigInteger('pr_item_id')->nullable()->after('stock_reserve_id');
            $table->foreign('pr_item_id')
                  ->references('id')
                  ->on('t_purchase_request_item')
                  ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('t_ppic_material_check_detail', function (Blueprint $table) {
            $table->dropForeign(['pr_item_id']);
            $table->dropColumn('pr_item_id');
        });
    }
};
