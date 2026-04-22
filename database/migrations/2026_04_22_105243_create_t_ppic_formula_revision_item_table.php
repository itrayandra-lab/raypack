<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambah kolom ke header revision: hapus kolom per-bahan-baku, tambah alasan umum
        Schema::table('t_ppic_formula_revision', function (Blueprint $table) {
            // Hapus kolom yang spesifik per bahan baku (dipindah ke tabel item)
            $table->dropForeign(['check_detail_id']);
            $table->dropForeign(['old_ingredient_master_id']);
            $table->dropForeign(['new_ingredient_master_id']);
            $table->dropColumn(['check_detail_id', 'old_ingredient_master_id', 'new_ingredient_master_id', 'alasan']);

            // Tambah kolom alasan umum di header
            $table->text('alasan')->after('formula_id');
        });

        // Tabel detail item revisi (bisa multiple per 1 pengajuan)
        Schema::create('t_ppic_formula_revision_item', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('revision_id');
            $table->foreign('revision_id')->references('id')->on('t_ppic_formula_revision')->onDelete('cascade');

            // Tipe: replace (ganti) atau add (tambah)
            $table->enum('type', ['replace', 'add'])->default('replace');

            // Untuk type=replace: bahan baku lama yang diganti
            $table->unsignedBigInteger('old_ingredient_master_id')->nullable();
            $table->foreign('old_ingredient_master_id')->references('id')->on('m_ingredient_master')->onDelete('set null');

            // Untuk type=replace: bahan baku baru pengganti
            // Untuk type=add: bahan baku yang ditambahkan
            $table->unsignedBigInteger('new_ingredient_master_id');
            $table->foreign('new_ingredient_master_id')->references('id')->on('m_ingredient_master')->onDelete('restrict');

            // Referensi ke detail cek (untuk type=replace, opsional untuk type=add)
            $table->unsignedBigInteger('check_detail_id')->nullable();
            $table->foreign('check_detail_id')->references('id')->on('t_ppic_material_check_detail')->onDelete('set null');

            // Alasan spesifik per item (opsional, bisa pakai alasan umum dari header)
            $table->text('alasan_item')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_ppic_formula_revision_item');
        Schema::table('t_ppic_formula_revision', function (Blueprint $table) {
            $table->dropColumn('alasan');
            $table->unsignedBigInteger('check_detail_id')->nullable()->after('formula_id');
            $table->unsignedBigInteger('old_ingredient_master_id')->nullable()->after('check_detail_id');
            $table->unsignedBigInteger('new_ingredient_master_id')->nullable()->after('old_ingredient_master_id');
            $table->text('alasan')->nullable()->after('new_ingredient_master_id');
        });
    }
};
