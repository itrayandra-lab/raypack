<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_qc_specification', function (Blueprint $table) {
            $table->id();
            // RAW_MATERIAL, PACKAGING, BULK (ruahan), FINISHED_GOOD (sama dengan t_quality_check.type)
            $table->string('type', 30);
            // Bahan baku: nama bahan baku + supplier (satu baris data teknis = satu supplier)
            $table->foreignId('ingredient_technical_id')->nullable()->constrained('m_ingredients_technical')->nullOnDelete();
            // Bahan pengemas: nama kemasan + supplier
            $table->foreignId('packaging_type_id')->nullable()->constrained('m_packaging_type')->nullOnDelete();
            // Ruahan & produk jadi: produk (ruahan juga menyimpan no formulasi)
            $table->foreignId('product_id')->nullable()->constrained('m_products')->nullOnDelete();
            $table->foreignId('formula_id')->nullable()->constrained('t_formula')->nullOnDelete();
            // Produk jadi: gambar
            $table->string('image', 500)->nullable();
            // Company user yang menginput
            $table->foreignId('company_id')->nullable()->constrained('m_company')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('type');
        });

        Schema::create('t_qc_specification_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qc_specification_id')->constrained('t_qc_specification')->cascadeOnDelete();
            // Format kemasan: "WADAH - Bentuk" (bagian - tes); lainnya: nama tes saja
            $table->string('specification_point');
            $table->text('specification')->nullable();
            $table->string('method')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_qc_specification_item');
        Schema::dropIfExists('t_qc_specification');
    }
};
