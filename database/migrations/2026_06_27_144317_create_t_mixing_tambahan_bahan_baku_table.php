<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_mixing_tambahan_bahan_baku', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mixing_id')->constrained('t_mixing')->cascadeOnDelete();
            $table->foreignId('ingredient_master_id')->constrained('m_ingredient_master')->cascadeOnDelete();
            $table->string('batch_no')->nullable();
            $table->decimal('percentage', 10, 3)->default(0);
            $table->decimal('qty_added', 15, 3)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_mixing_tambahan_bahan_baku');
    }
};
