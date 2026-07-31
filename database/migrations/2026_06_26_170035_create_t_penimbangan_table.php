<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_penimbangan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('production_item_id');
            $table->unsignedBigInteger('check_detail_id')->nullable();
            $table->unsignedBigInteger('ingredient_master_id')->nullable();
            $table->unsignedBigInteger('stock_id')->nullable();
            $table->string('nama_bahan')->nullable();
            $table->string('supplier_name')->nullable();
            $table->string('batch_no')->nullable();
            $table->decimal('qty_required', 15, 3)->default(0);
            $table->decimal('qty_actual', 15, 3)->default(0);
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->unsignedBigInteger('qc_id')->nullable();
            $table->text('qc_notes')->nullable();
            $table->timestamp('qc_at')->nullable();
            $table->timestamps();

            $table->foreign('production_item_id')->references('id')->on('t_production_items')->onDelete('cascade');
            $table->foreign('check_detail_id')->references('id')->on('t_ppic_material_check_detail')->onDelete('set null');
            $table->foreign('ingredient_master_id')->references('id')->on('m_ingredient_master')->onDelete('set null');
            $table->foreign('stock_id')->references('id')->on('t_stock')->onDelete('set null');
            $table->foreign('operator_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('qc_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_penimbangan');
    }
};
