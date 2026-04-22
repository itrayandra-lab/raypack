<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_ppic_formula_revision', function (Blueprint $table) {
            $table->id();

            // Referensi ke sesi cek PPIC
            $table->unsignedBigInteger('check_id');
            $table->foreign('check_id')->references('id')->on('t_ppic_material_check')->onDelete('cascade');

            // Referensi ke detail bahan baku yang ingin diganti
            $table->unsignedBigInteger('check_detail_id');
            $table->foreign('check_detail_id')->references('id')->on('t_ppic_material_check_detail')->onDelete('cascade');

            // Formulasi yang perlu direvisi
            $table->unsignedBigInteger('formula_id');
            $table->foreign('formula_id')->references('id')->on('t_formula')->onDelete('cascade');

            // Bahan baku lama (yang ingin diganti)
            $table->unsignedBigInteger('old_ingredient_master_id');
            $table->foreign('old_ingredient_master_id')->references('id')->on('m_ingredient_master')->onDelete('restrict');

            // Bahan baku baru (pengganti yang diusulkan PPIC)
            $table->unsignedBigInteger('new_ingredient_master_id');
            $table->foreign('new_ingredient_master_id')->references('id')->on('m_ingredient_master')->onDelete('restrict');

            // Alasan pengajuan revisi
            $table->text('alasan');

            // Status: pending → in_progress → selesai / ditolak
            $table->enum('status', ['pending', 'in_progress', 'selesai', 'ditolak'])->default('pending');

            // Catatan dari R&D
            $table->text('rnd_note')->nullable();

            // Formula baru hasil trial R&D (diisi setelah R&D selesai)
            $table->unsignedBigInteger('new_formula_id')->nullable();
            $table->foreign('new_formula_id')->references('id')->on('t_formula')->onDelete('set null');

            // Tracking
            $table->unsignedBigInteger('requested_by');
            $table->foreign('requested_by')->references('id')->on('users')->onDelete('restrict');

            $table->unsignedBigInteger('processed_by')->nullable();
            $table->foreign('processed_by')->references('id')->on('users')->onDelete('set null');

            $table->timestamp('processed_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_ppic_formula_revision');
    }
};
