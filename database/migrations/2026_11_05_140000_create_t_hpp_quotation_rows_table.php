<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_hpp_quotation_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hpp_calculation_id')->constrained('t_hpp_calculations')->cascadeOnDelete();
            $table->decimal('moq', 15, 4);
            $table->decimal('netto_ml', 15, 4);
            $table->decimal('hpp_per_gram', 15, 4);
            $table->decimal('jumlah_netto', 15, 4);
            $table->json('costs')->nullable();
            $table->decimal('harga', 15, 4);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_hpp_quotation_rows');
    }
};
