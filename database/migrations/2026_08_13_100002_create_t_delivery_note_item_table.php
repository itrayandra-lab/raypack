<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_delivery_note_item', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('delivery_note_id')->comment('FK ke t_delivery_note');
            $table->integer('row_number')->default(1);
            $table->string('item_type', 30)->default('product')->comment('product / ingredient / packaging / other');
            $table->unsignedBigInteger('item_id')->nullable()->comment('ID item sesuai item_type');
            $table->unsignedBigInteger('product_id')->nullable()->comment('FK ke m_products (khusus item_type=product)');
            $table->string('nama_produk')->comment('Nama barang (snapshot)');
            $table->string('na_number')->nullable()->comment('No. NA');
            $table->decimal('qty_po', 12, 3)->nullable()->comment('Qty di PO (untuk kategori FG)');
            $table->decimal('qty', 12, 3)->default(0);
            $table->string('batch_no')->nullable()->comment('No. batch produksi');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->foreign('delivery_note_id')->references('id')->on('t_delivery_note')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('m_products')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_delivery_note_item');
    }
};
