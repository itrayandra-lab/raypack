<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_orders', function (Blueprint $t) {
            $t->text('shipping_address')->nullable()->after('delivery_date');
        });
        // Alamat perusahaan dan rekening bisa lebih panjang dari 100 karakter.
        Schema::table('settings', function (Blueprint $t) {
            $t->text('value')->change();
        });
    }

    public function down(): void
    {
        Schema::table('delivery_orders', function (Blueprint $t) {
            $t->dropColumn('shipping_address');
        });
        Schema::table('settings', function (Blueprint $t) {
            $t->string('value', 100)->change();
        });
    }
};
