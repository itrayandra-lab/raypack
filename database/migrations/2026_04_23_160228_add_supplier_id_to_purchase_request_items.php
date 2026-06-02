<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_purchase_request_item', function (Blueprint $table) {
            $table->unsignedBigInteger('supplier_id')->nullable()->after('item_id');
            $table->foreign('supplier_id')->references('id')->on('m_supplier')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('t_purchase_request_item', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
            $table->dropColumn('supplier_id');
        });
    }
};
