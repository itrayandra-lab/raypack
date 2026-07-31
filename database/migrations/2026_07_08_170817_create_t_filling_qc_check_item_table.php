<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_filling_qc_check_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('filling_qc_check_id')->constrained('t_filling_qc_check')->cascadeOnDelete();
            $table->string('point_pengecekan');
            $table->string('standar')->nullable();
            $table->string('hasil')->nullable();
            $table->enum('status', ['sesuai', 'tidak_sesuai'])->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_filling_qc_check_item');
    }
};
