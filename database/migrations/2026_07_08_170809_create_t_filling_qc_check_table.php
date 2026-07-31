<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_filling_qc_check', function (Blueprint $table) {
            $table->id();
            $table->foreignId('filling_id')->constrained('t_filling')->cascadeOnDelete();
            $table->integer('qc_round')->default(1);
            $table->string('qc_no')->nullable();
            $table->foreignId('checker_id')->nullable()->constrained('users');
            $table->text('catatan')->nullable();
            $table->enum('status', ['draft', 'diterima', 'revisi', 'ditolak'])->default('draft');
            $table->dateTime('checked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_filling_qc_check');
    }
};
