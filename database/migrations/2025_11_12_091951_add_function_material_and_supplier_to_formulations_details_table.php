<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('formulations_details', function (Blueprint $table) {
            $table->foreignId('function_materials_id')->nullable()->constrained('function_materials')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('raw_material_id')->nullable()->constrained('raw_materials')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('formulations_details', function (Blueprint $table) {
            $table->dropForeign(['function_materials_id']);
            $table->dropForeign(['raw_material_id']);
            $table->dropForeign(['supplier_id']);
            
            $table->dropColumn(['function_materials_id', 'raw_material_id', 'supplier_id']);
        });
    }
};
