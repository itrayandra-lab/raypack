<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_ppic_material_check_detail', function (Blueprint $table) {
            $table->dropForeign('t_ppic_material_check_detail_formula_detail_id_foreign');
            $table->foreign('formula_detail_id', 't_ppic_material_check_detail_formula_detail_id_foreign')
                  ->references('id')
                  ->on('t_formula_detail')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('t_ppic_material_check_detail', function (Blueprint $table) {
            $table->dropForeign('t_ppic_material_check_detail_formula_detail_id_foreign');
            $table->foreign('formula_detail_id', 't_ppic_material_check_detail_formula_detail_id_foreign')
                  ->references('id')
                  ->on('t_formula_detail')
                  ->onDelete('restrict');
        });
    }
};
