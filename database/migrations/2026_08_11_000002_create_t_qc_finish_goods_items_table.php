<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_qc_finish_goods_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qc_finish_goods_id')->constrained('t_qc_finish_goods')->cascadeOnDelete();
            $table->string('point_pengecekan');
            $table->string('standar')->nullable();
            $table->string('hasil')->nullable();
            $table->string('ket')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_qc_finish_goods_items');
    }
};
