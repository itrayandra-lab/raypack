<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('t_sample_delivery_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained('t_sample_delivery')->onDelete('cascade')->comment('FK to t_sample_delivery');
            $table->foreignId('formula_id')->constrained('t_formula')->comment('FK to t_formula (Ambil No Request, Tgl, Produk, Satuan)');
            $table->decimal('netto_custom', 10, 2)->comment('Netto (Input manual saat kirim)');
            $table->integer('qty_send')->comment('Jumlah sampel dikirim');
            $table->text('remark_item')->nullable()->comment('Keterangan tambahan');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_sample_delivery_item');
    }
};