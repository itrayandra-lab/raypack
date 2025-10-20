<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_material_details', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique('raw_material_details_code_unique');
            $table->foreignId('supplier_id')->constrained('suppliers')->onUpdate('cascade')->onDelete('cascade');
            $table->integer('type')->default(1); // 1 = detail material, 2 = antara
            $table->foreignId('raw_material_id')->constrained('raw_materials')->onUpdate('cascade')->onDelete('cascade');
            $table->string('function')->nullable();
            $table->foreignId('function_materials_id')->constrained('function_materials')->onUpdate('cascade')->onDelete('cascade');
            $table->boolean('is_halal')->default(false);
            $table->string('stock_type')->nullable();
            $table->integer('stock_quantity')->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('manufacturer_country')->nullable();
            $table->string('dosage_form');
            $table->string('halal_certified_by')->nullable();
            $table->string('halal_certificate_number')->nullable();
            $table->date('halal_certificate_expiry')->nullable();
            $table->timestamps();

            // Additional indexes
            $table->index('type', 'raw_material_details_type_index');
            $table->index('is_halal', 'raw_material_details_is_halal_index');
            $table->index('dosage_form', 'raw_material_details_dosage_form_index');
            $table->index('halal_certificate_expiry', 'raw_material_details_halal_expiry_index');
            $table->index(['type', 'is_halal'], 'raw_material_details_type_is_halal_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_material_details');
    }
};