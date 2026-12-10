<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_price_requests', function (Blueprint $table) {
            // Penawaran harga (quotation) yang dibuat tim HPP untuk request ini.
            $table->foreignId('quotation_id')->nullable()->after('customer_id')->constrained('t_quotations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('t_price_requests', function (Blueprint $table) {
            $table->dropForeign(['quotation_id']);
            $table->dropColumn('quotation_id');
        });
    }
};
