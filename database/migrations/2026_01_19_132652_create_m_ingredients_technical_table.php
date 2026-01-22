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
        Schema::create('m_ingredients_technical', function (Blueprint $table) {
            $table->id();
            $table->string('ingredient_name');
            $table->string('inci_name');
            $table->string('cas_number')->nullable();
            $table->unsignedBigInteger('function_id');
            $table->unsignedBigInteger('supplier_id');
            $table->string('appearance')->nullable();
            $table->string('odor')->nullable();
            $table->string('ph_range')->nullable();
            $table->integer('shelf_life_months')->nullable();
            $table->enum('halal_status', ['Belum', 'Halal'])->default('Belum');
            $table->string('halal_certification_body')->nullable();
            $table->string('msds_file_path', 500)->nullable();
            $table->string('coa_sample_path', 500)->nullable();
            $table->string('specification_file_path', 500)->nullable();
            $table->string('producer_country')->nullable();
            $table->enum('dosage_form', ['2 Phase', 'Padat', 'Cair', 'Cairan Kental', 'Serbuk', 'Serbuk Compact', 'Krim', 'Lotion', 'Krim Foam', 'Krim Gel', 'Gel', 'Paste', 'Clay', 'Oil'])->nullable();
            $table->text('technical_note')->nullable();
            $table->timestamps();

            $table->foreign('function_id')->references('id')->on('m_ingredient_function')->onDelete('cascade');
            $table->foreign('supplier_id')->references('id')->on('m_supplier')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_ingredients_technical');
    }
};
