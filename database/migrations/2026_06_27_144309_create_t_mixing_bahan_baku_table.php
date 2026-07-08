<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_mixing_bahan_baku', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mixing_id')->constrained('t_mixing')->cascadeOnDelete();
            $table->foreignId('check_detail_id')->constrained('t_ppic_material_check_detail')->cascadeOnDelete();
            $table->foreignId('ingredient_master_id')->constrained('m_ingredient_master')->cascadeOnDelete();
            $table->boolean('is_checked')->default(false);
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_mixing_bahan_baku');
    }
};
