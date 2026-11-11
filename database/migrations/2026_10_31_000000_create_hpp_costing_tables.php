<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_costing_parameters', function (Blueprint $table) {
            $table->id();
            $table->decimal('vat_percentage', 5, 2)->default(11.00);
            $table->decimal('price_divisor', 12, 4)->default(1000.0000);
            $table->string('default_addition_input', 50)->default('x 1');
            $table->timestamps();
        });

        Schema::create('t_hpp_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formula_id')->nullable()->constrained('t_formula')->nullOnDelete();
            $table->string('formula_number', 50)->index();
            $table->unsignedSmallInteger('revision_no')->default(1);
            $table->enum('vat_status', ['vat', 'non_vat'])->default('vat');
            $table->decimal('vat_percentage', 5, 2)->default(11.00);
            $table->decimal('price_divisor', 12, 4)->default(1000.0000);
            $table->enum('addition_type', ['multiply', 'plus', 'percentage']);
            $table->string('addition_input', 50);
            $table->decimal('addition_value', 12, 4);
            $table->decimal('total_materials_cost', 15, 4);
            $table->decimal('total_vat_amount', 15, 4)->default(0);
            $table->decimal('addition_amount', 15, 4)->default(0);
            $table->decimal('final_price_per_gram', 15, 4);
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['formula_number', 'revision_no'], 'hpp_formula_revision_unique');
        });

        Schema::create('t_hpp_calculation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hpp_calculation_id')->constrained('t_hpp_calculations')->cascadeOnDelete();
            $table->foreignId('raw_material_id')->nullable()->constrained('m_ingredients_technical')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('m_supplier')->nullOnDelete();
            $table->string('raw_material_name');
            $table->string('supplier_name')->nullable();
            $table->decimal('percentage', 8, 4);
            $table->decimal('price_per_kg', 15, 4);
            $table->decimal('price_per_gram', 15, 4);
            $table->decimal('total_price', 15, 4);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['hpp_calculation_id', 'raw_material_id'], 'hpp_items_calculation_material_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_hpp_calculation_items');
        Schema::dropIfExists('t_hpp_calculations');
        Schema::dropIfExists('t_costing_parameters');
    }
};
