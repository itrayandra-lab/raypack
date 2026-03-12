<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('t_formula_detail', function (Blueprint $table) {
            // Add indexes for better performance on Monitoring queries
            $table->index(['formula_id', 'ingredient_master_id'], 't_formula_detail_formula_ingredient_index');
            $table->index(['supplier_id'], 't_formula_detail_supplier_index');
            $table->index(['percentage'], 't_formula_detail_percentage_index');
        });

        Schema::table('t_formula', function (Blueprint $table) {
            // Add indexes for better performance on formula queries
            $table->index(['status', 'created_at'], 't_formula_status_created_index');
            $table->index(['sample_request_id'], 't_formula_sample_request_index');
        });

        Schema::table('t_sample_request', function (Blueprint $table) {
            // Add indexes for better performance on sample request queries
            $table->index(['brand_id'], 't_sample_request_brand_index');
            $table->index(['no_request', 'brand_id'], 't_sample_request_no_brand_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_formula_detail', function (Blueprint $table) {
            $table->dropIndex('t_formula_detail_formula_ingredient_index');
            $table->dropIndex('t_formula_detail_supplier_index');
            $table->dropIndex('t_formula_detail_percentage_index');
        });

        Schema::table('t_formula', function (Blueprint $table) {
            $table->dropIndex('t_formula_status_created_index');
            $table->dropIndex('t_formula_sample_request_index');
        });

        Schema::table('t_sample_request', function (Blueprint $table) {
            $table->dropIndex('t_sample_request_brand_index');
            $table->dropIndex('t_sample_request_no_brand_index');
        });
    }
};