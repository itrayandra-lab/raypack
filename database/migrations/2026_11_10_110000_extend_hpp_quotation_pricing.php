<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_hpp_quotation_extra_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hpp_calculation_id')->constrained('t_hpp_calculations')->cascadeOnDelete();
            $table->string('name', 100);
            $table->decimal('price', 15, 4)->default(0);
            $table->decimal('qty', 15, 4)->default(1);
            $table->decimal('netto_ml', 15, 4);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('t_hpp_quotation_rows', function (Blueprint $table) {
            $table->decimal('extra_total', 15, 4)->default(0)->after('harga');
            $table->decimal('total_price', 15, 4)->default(0)->after('extra_total');
            $table->decimal('offer_price', 15, 4)->default(0)->after('total_price');
            $table->decimal('vat_amount', 15, 4)->nullable()->after('offer_price');
            $table->decimal('offer_price_with_vat', 15, 4)->nullable()->after('vat_amount');
        });

        Schema::table('t_hpp_calculations', function (Blueprint $table) {
            $table->enum('quotation_vat_status', ['vat', 'non_vat'])->default('non_vat')->after('customer_id');
            $table->decimal('quotation_vat_percentage', 5, 2)->nullable()->after('quotation_vat_status');
        });
    }

    public function down(): void
    {
        Schema::table('t_hpp_calculations', function (Blueprint $table) {
            $table->dropColumn(['quotation_vat_status', 'quotation_vat_percentage']);
        });

        Schema::table('t_hpp_quotation_rows', function (Blueprint $table) {
            $table->dropColumn(['extra_total', 'total_price', 'offer_price', 'vat_amount', 'offer_price_with_vat']);
        });

        Schema::dropIfExists('t_hpp_quotation_extra_costs');
    }
};
