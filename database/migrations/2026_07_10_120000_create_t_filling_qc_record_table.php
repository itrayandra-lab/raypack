<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_filling_qc_record', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('filling_id');
            $table->foreign('filling_id')->references('id')->on('t_filling')->cascadeOnDelete();
            $table->integer('qc_round');
            $table->unsignedBigInteger('checked_by')->nullable();
            $table->foreign('checked_by')->references('id')->on('users')->nullOnDelete();
            $table->string('status', 20)->nullable();
            $table->text('catatan')->nullable();
            $table->json('sampling_data')->nullable();
            $table->dateTime('checked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_filling_qc_record');
    }
};
