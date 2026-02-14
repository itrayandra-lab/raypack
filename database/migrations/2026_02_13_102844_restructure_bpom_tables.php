<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('t_bpom_netto');
        Schema::dropIfExists('t_bpom');

        Schema::create('t_bpom', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique()->comment('Kode unik pengajuan (Contoh: ADW/BPOM/2026/001)');
            $table->unsignedBigInteger('brand_id')->comment('FK to m_brand');
            $table->date('request_date')->comment('Tanggal pengajuan');
            $table->enum('status', ['submission', 'accepted', 'revision_needed'])->default('submission');
            $table->unsignedBigInteger('created_by')->comment('FK to users');
            $table->timestamps();

            $table->foreign('brand_id')->references('id')->on('m_brand')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('t_bpom_product', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bpom_id')->comment('FK to t_bpom');
            $table->unsignedBigInteger('formula_id')->comment('FK to t_formula');
            $table->string('product_name', 255);
            $table->string('product_form', 100)->nullable()->comment('Bentuk produk');
            $table->string('product_color', 100)->nullable()->comment('Warna produk');
            $table->timestamps();

            $table->foreign('bpom_id')->references('id')->on('t_bpom')->onDelete('cascade');
            $table->foreign('formula_id')->references('id')->on('t_formula')->onDelete('cascade');
        });

        Schema::create('t_bpom_product_packaging', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->comment('FK to t_bpom_product');
            $table->unsignedBigInteger('packaging_type_id')->comment('FK to m_packaging_type');
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('t_bpom_product')->onDelete('cascade');
            $table->foreign('packaging_type_id')->references('id')->on('m_packaging_type')->onDelete('cascade');
        });

        Schema::create('t_bpom_product_netto', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->comment('FK to t_bpom_product');
            $table->decimal('netto_value', 10, 2);
            $table->unsignedBigInteger('uom_id')->comment('FK to m_uom');
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('t_bpom_product')->onDelete('cascade');
            $table->foreign('uom_id')->references('id')->on('m_uom')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_bpom_product_netto');
        Schema::dropIfExists('t_bpom_product_packaging');
        Schema::dropIfExists('t_bpom_product');
        Schema::dropIfExists('t_bpom');
    }
};
