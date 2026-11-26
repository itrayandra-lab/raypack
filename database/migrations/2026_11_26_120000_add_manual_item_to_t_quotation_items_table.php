<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tipe quotation: hpp (item dari HPP, format MoQ/netto/harga) atau jasa (nama item, harga, keterangan manual).
        Schema::table('t_quotations', function (Blueprint $table) {
            $table->string('type', 20)->default('hpp')->after('revision_no');
        });

        Schema::table('t_quotation_items', function (Blueprint $table) {
            $table->dropForeign(['hpp_calculation_id']);
        });

        Schema::table('t_quotation_items', function (Blueprint $table) {
            // Quotation jasa tidak memakai HPP: nama item dan harga disimpan langsung di item.
            $table->unsignedBigInteger('hpp_calculation_id')->nullable()->change();
            $table->string('item_name')->nullable()->after('quotation_id');
            $table->decimal('price', 15, 2)->nullable()->after('item_name');

            $table->foreign('hpp_calculation_id')->references('id')->on('t_hpp_calculations')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('t_quotation_items', function (Blueprint $table) {
            $table->dropForeign(['hpp_calculation_id']);
        });

        \Illuminate\Support\Facades\DB::table('t_quotation_items')->whereNull('hpp_calculation_id')->delete();

        Schema::table('t_quotation_items', function (Blueprint $table) {
            $table->dropColumn(['item_name', 'price']);
            $table->unsignedBigInteger('hpp_calculation_id')->nullable(false)->change();
            $table->foreign('hpp_calculation_id')->references('id')->on('t_hpp_calculations')->restrictOnDelete();
        });

        Schema::table('t_quotations', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
