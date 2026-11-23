<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * QC produk jadi digabung ke t_quality_check / t_quality_check_item (type FINISHED_GOOD).
 * Kedua tabel lama sudah kosong dan tidak dipakai lagi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('t_qc_finish_goods_items');
        Schema::dropIfExists('t_qc_finish_goods');
    }

    public function down(): void
    {
        Schema::create('t_qc_finish_goods', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('production_item_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('batch_number')->nullable();
            $table->string('product_name')->nullable();
            $table->string('conclusion', 20)->nullable();
            $table->string('deviation_file')->nullable();
            $table->text('deviation_note')->nullable();
            $table->unsignedBigInteger('checked_by')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('t_qc_finish_goods_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('qc_finish_goods_id');
            $table->string('point_pengecekan')->nullable();
            $table->string('standar')->nullable();
            $table->string('hasil')->nullable();
            $table->string('ket')->nullable();
            $table->timestamps();
        });
    }
};
