<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('t_qc_finish_goods_items');
        Schema::dropIfExists('t_qc_finish_goods');

        Schema::create('t_qc_finish_goods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_item_id')->unique()->constrained('t_production_items')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('m_products')->nullOnDelete();
            $table->string('batch_number');
            $table->string('product_name')->nullable();
            $table->enum('conclusion', ['diluluskan', 'ditolak'])->nullable();
            $table->string('deviation_file')->nullable();
            $table->text('deviation_note')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('t_qc_finish_goods_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qc_finish_goods_id')->constrained('t_qc_finish_goods')->cascadeOnDelete();
            $table->string('point_pengecekan');
            $table->string('standar')->nullable();
            $table->string('hasil')->nullable();
            $table->string('ket')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_qc_finish_goods_items');
        Schema::dropIfExists('t_qc_finish_goods');
    }
};
