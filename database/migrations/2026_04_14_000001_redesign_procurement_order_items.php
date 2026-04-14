<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hapus kolom currency/exchange_rate dari header (tidak relevan lagi)
        Schema::table('t_procurement_order', function (Blueprint $table) {
            $table->dropColumn(['currency', 'exchange_rate']);
        });

        // Redesign kolom item
        Schema::table('t_procurement_order_item', function (Blueprint $table) {
            $table->dropColumn(['unit_price', 'discount_percent', 'tax_percent', 'total_price']);

            // Kolom baru
            $table->unsignedBigInteger('converter_id')->nullable()->after('uom_id');
            $table->foreign('converter_id')->references('id')->on('m_converters')->nullOnDelete();
            $table->string('currency_code', 10)->nullable()->after('converter_id'); // USD, JYP, EUR, dll
            $table->decimal('kurs', 15, 4)->default(1)->after('currency_code');     // snapshot kurs
            $table->decimal('price_foreign', 15, 4)->nullable()->after('kurs');     // harga dalam mata uang asing
            $table->decimal('price_idr', 15, 2)->nullable()->after('price_foreign');// harga langsung IDR
            $table->decimal('idr_result', 15, 2)->default(0)->after('price_idr');  // (kurs×price_foreign) + price_idr
            $table->decimal('discount_percent', 5, 2)->default(0)->after('idr_result');
            $table->decimal('total_price', 15, 2)->default(0)->after('discount_percent'); // idr_result × qty × (1-disc%)
        });
    }

    public function down(): void
    {
        Schema::table('t_procurement_order_item', function (Blueprint $table) {
            $table->dropForeign(['converter_id']);
            $table->dropColumn(['converter_id', 'currency_code', 'kurs', 'price_foreign', 'price_idr', 'idr_result', 'discount_percent', 'total_price']);
            $table->decimal('unit_price', 15, 4)->default(0);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('tax_percent', 5, 2)->default(0);
            $table->decimal('total_price', 15, 2)->default(0);
        });

        Schema::table('t_procurement_order', function (Blueprint $table) {
            $table->string('currency', 10)->default('IDR');
            $table->decimal('exchange_rate', 15, 4)->default(1);
        });
    }
};
