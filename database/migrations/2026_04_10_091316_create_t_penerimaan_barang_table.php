<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_penerimaan_barang', function (Blueprint $table) {
            $table->id();
            $table->string('no_penerimaan')->unique();
            $table->unsignedBigInteger('warehouse_id');
            $table->date('date_in');
            $table->string('surat_jalan')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('attachment_file')->nullable();
            $table->string('nama_pengirim')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('status')->default('draft'); // draft, confirmed
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('warehouse_id')->references('id')->on('m_warehouse');
            $table->foreign('supplier_id')->references('id')->on('m_supplier');
            $table->foreign('customer_id')->references('id')->on('m_customer');
            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('updated_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_penerimaan_barang');
    }
};
