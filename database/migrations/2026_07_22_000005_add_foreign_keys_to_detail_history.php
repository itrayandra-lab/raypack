<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_ppic_material_check_detail_history', function (Blueprint $table) {
            $table->foreign('check_detail_id', 'fk_mcdh_detail')->references('id')->on('t_ppic_material_check_detail')->onDelete('set null');
            $table->foreign('check_id', 'fk_mcdh_check')->references('id')->on('t_ppic_material_check')->onDelete('cascade');
            $table->foreign('ingredient_master_id', 'fk_mcdh_im')->references('id')->on('m_ingredient_master')->onDelete('set null');
            $table->foreign('created_by', 'fk_mcdh_user')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('t_ppic_material_check_detail_history', function (Blueprint $table) {
            $table->dropForeign('fk_mcdh_detail');
            $table->dropForeign('fk_mcdh_check');
            $table->dropForeign('fk_mcdh_im');
            $table->dropForeign('fk_mcdh_user');
        });
    }
};
