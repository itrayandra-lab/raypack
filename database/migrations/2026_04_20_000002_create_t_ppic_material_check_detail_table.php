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
        Schema::create('t_ppic_material_check_detail', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('check_id');
            $table->unsignedBigInteger('ingredient_master_id');
            $table->unsignedBigInteger('formula_detail_id');
            $table->decimal('percentage', 8, 3);
            $table->decimal('qty_kebutuhan', 15, 3);
            $table->decimal('qty_tersedia', 15, 3)->default(0);
            $table->enum('status_ketersediaan', ['CUKUP', 'KURANG']);
            $table->decimal('selisih_kekurangan', 15, 3)->default(0);
            $table->unsignedBigInteger('stock_reserve_id')->nullable();
            $table->timestamps();

            $table->foreign('check_id', 't_ppic_material_check_detail_check_id_foreign')
                  ->references('id')
                  ->on('t_ppic_material_check')
                  ->onDelete('cascade');

            $table->foreign('ingredient_master_id', 't_ppic_material_check_detail_ingredient_master_id_foreign')
                  ->references('id')
                  ->on('m_ingredient_master')
                  ->onDelete('restrict');

            $table->foreign('formula_detail_id', 't_ppic_material_check_detail_formula_detail_id_foreign')
                  ->references('id')
                  ->on('t_formula_detail')
                  ->onDelete('restrict');

            $table->foreign('stock_reserve_id', 't_ppic_material_check_detail_stock_reserve_id_foreign')
                  ->references('id')
                  ->on('t_stock_reserve')
                  ->onDelete('set null');

            // Indexes
            $table->index('check_id');
            $table->index('ingredient_master_id');
            $table->index('status_ketersediaan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_ppic_material_check_detail');
    }
};
