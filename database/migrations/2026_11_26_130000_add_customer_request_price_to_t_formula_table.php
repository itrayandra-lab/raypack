<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_formula', function (Blueprint $table) {
            // Customer Request Price (nomor request CRPyy-nnn) dan opsi Untuk Marketing (nomor request mengikuti kode Sales/Marketing).
            $table->boolean('is_customer_request_price')->default(false)->after('is_innovation');
            $table->boolean('for_marketing')->default(false)->after('is_customer_request_price');
        });
    }

    public function down(): void
    {
        Schema::table('t_formula', function (Blueprint $table) {
            $table->dropColumn(['is_customer_request_price', 'for_marketing']);
        });
    }
};
