<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_retur_barang', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_retur', 50)->unique();
            $table->foreignId('procurement_order_id')->constrained('t_procurement_order')->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('m_supplier')->nullOnDelete();
            $table->date('tanggal_retur');
            $table->string('no_invoice_retur', 100)->nullable()->comment('Nomor invoice/dokumen retur ke supplier');
            $table->text('alasan')->comment('Alasan retur wajib diisi');
            $table->string('catatan', 500)->nullable();
            $table->foreignId('dibuat_oleh')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('t_retur_barang_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('retur_barang_id')->constrained('t_retur_barang')->cascadeOnDelete();
            $table->foreignId('procurement_order_item_id')->constrained('t_procurement_order_item')->cascadeOnDelete();
            $table->decimal('qty_retur', 12, 4);
            $table->string('alasan_item', 500)->nullable()->comment('Alasan spesifik per item jika berbeda');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_retur_barang_item');
        Schema::dropIfExists('t_retur_barang');
    }
};
