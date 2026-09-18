<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_production_calculation_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('formula_id')->nullable();
            $table->string('formula_no')->nullable();
            $table->string('product_name')->nullable();
            $table->string('product_name_rnd')->nullable();
            $table->decimal('qty_produksi', 15, 3);
            $table->decimal('netto', 15, 3);
            $table->enum('overhead_type', ['Persentase', 'Nominal', 'None'])->default('None');
            $table->decimal('overhead_value', 10, 3)->default(0);
            $table->decimal('total_produksi', 15, 3);
            $table->string('no_batch', 50)->nullable();
            $table->text('keterangan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('formula_id', 't_pch_formula_id_foreign')->references('id')->on('t_formula')->onDelete('set null');
            $table->foreign('created_by', 't_pch_created_by_foreign')->references('id')->on('users')->onDelete('set null');

            $table->index('formula_id');
            $table->index('created_by');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_production_calculation_history');
    }
};