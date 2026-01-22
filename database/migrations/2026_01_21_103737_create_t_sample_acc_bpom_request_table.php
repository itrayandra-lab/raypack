<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_sample_acc_bpom_request', function (Blueprint $table) {
            $table->id();
            $table->date('request_date')->comment('Tanggal Pengajuan ACC');
            $table->foreignId('formula_id')->constrained('t_formula')->onDelete('cascade')->comment('FK to t_formula (Kode Formulasi ACC - Relasi Utama)');
            $table->string('bpom_brand_name')->comment('Nama Merek (Untuk Notif BPOM)');
            $table->string('bpom_product_name')->comment('Nama Produk Notif BPOM');
            $table->string('bpom_netto')->comment('Netto Produk Notif BPOM');
            $table->string('bpom_packaging_type')->comment('Jenis Kemasan Notif BPOM (ex: Tube dan dus)');
            $table->string('product_knowledge_file')->nullable()->comment('Path/Link File Dokumen Product Knowledge (PDF)');
            $table->text('additional_note')->nullable()->comment('Catatan tambahan');
            $table->enum('status_acc', ['pending', 'accepted', 'revision_needed'])->default('pending')->comment('Status ACC');
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade')->comment('FK to users (Marketing/Admin)');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_sample_acc_bpom_request');
    }
};