<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * t_quality_check_item.mixing_qc_id -> quality_check_id (tabel induknya t_quality_check).
 * t_quality_check_visco tetap memakai mixing_qc_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_quality_check_item', function (Blueprint $table) {
            $table->dropForeign('t_mixing_qc_item_mixing_qc_id_foreign');
        });

        Schema::table('t_quality_check_item', function (Blueprint $table) {
            $table->renameColumn('mixing_qc_id', 'quality_check_id');
        });

        Schema::table('t_quality_check_item', function (Blueprint $table) {
            $table->foreign('quality_check_id', 't_quality_check_item_quality_check_id_foreign')
                ->references('id')->on('t_quality_check')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('t_quality_check_item', function (Blueprint $table) {
            $table->dropForeign('t_quality_check_item_quality_check_id_foreign');
        });

        Schema::table('t_quality_check_item', function (Blueprint $table) {
            $table->renameColumn('quality_check_id', 'mixing_qc_id');
        });

        Schema::table('t_quality_check_item', function (Blueprint $table) {
            $table->foreign('mixing_qc_id', 't_mixing_qc_item_mixing_qc_id_foreign')
                ->references('id')->on('t_quality_check')->cascadeOnDelete();
        });
    }
};
