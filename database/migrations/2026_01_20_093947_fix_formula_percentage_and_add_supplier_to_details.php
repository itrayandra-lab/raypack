<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Fix total_percentage field size in t_formula
        Schema::table('t_formula', function (Blueprint $table) {
            $table->decimal('total_percentage', 6, 3)->default(0)->change();
        });

        // Add supplier_id to t_formula_detail if not exists
        if (!Schema::hasColumn('t_formula_detail', 'supplier_id')) {
            Schema::table('t_formula_detail', function (Blueprint $table) {
                $table->unsignedBigInteger('supplier_id')->nullable()->after('ingredient_inci_map_id');
                $table->foreign('supplier_id')->references('id')->on('m_supplier')->onDelete('set null');
            });
        }
    }

    public function down()
    {
        Schema::table('t_formula', function (Blueprint $table) {
            $table->decimal('total_percentage', 5, 3)->default(0)->change();
        });

        if (Schema::hasColumn('t_formula_detail', 'supplier_id')) {
            Schema::table('t_formula_detail', function (Blueprint $table) {
                $table->dropForeign(['supplier_id']);
                $table->dropColumn('supplier_id');
            });
        }
    }
};