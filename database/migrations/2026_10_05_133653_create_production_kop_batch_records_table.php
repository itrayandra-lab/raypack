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
        Schema::create('production_kop_batch_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_item_id')->constrained('t_production_items')->cascadeOnDelete();
            
            // 6 individual FK columns (one per type) - shorter names for FK constraint limits
            $table->foreignId('weighing_id')->nullable()->constrained('kop_batch_records')->nullOnDelete();
            $table->foreignId('raw_material_id')->nullable()->constrained('kop_batch_records')->nullOnDelete();
            $table->foreignId('packaging_id')->nullable()->constrained('kop_batch_records')->nullOnDelete();
            $table->foreignId('readiness_id')->nullable()->constrained('kop_batch_records')->nullOnDelete();
            $table->foreignId('line_inspection_id')->nullable()->constrained('kop_batch_records')->nullOnDelete();
            $table->foreignId('review_id')->nullable()->constrained('kop_batch_records')->nullOnDelete();
            
            $table->timestamps();
            
            // Unique per production item
            $table->unique('production_item_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_kop_batch_records');
    }
};
