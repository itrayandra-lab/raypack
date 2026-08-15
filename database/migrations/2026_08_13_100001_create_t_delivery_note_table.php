<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_delivery_note', function (Blueprint $table) {
            $table->id();
            $table->string('sj_no')->unique()->comment('Nomor surat jalan');
            $table->string('order_number', 10)->nullable()->comment('Urutan nomor per bulan');
            $table->unsignedBigInteger('po_id')->nullable()->comment('FK ke t_purchase_orders, boleh kosong');
            $table->date('po_date')->nullable()->comment('Tanggal PO (snapshot)');
            $table->unsignedBigInteger('category_id')->nullable()->comment('FK m_attribute (SJ_CATEGORY)');
            $table->date('delivery_date');
            $table->unsignedBigInteger('customer_id')->comment('FK ke m_customer');
            $table->unsignedBigInteger('customer_address_id')->nullable()->comment('FK ke m_address');
            $table->string('address_name')->nullable()->comment('Label alamat pengiriman');
            $table->text('delivery_address')->nullable()->comment('Alamat lengkap pengiriman (snapshot)');
            $table->string('phone_number', 30)->nullable()->comment('No telp penerima (snapshot)');
            $table->string('receiver_name')->nullable()->comment('Nama penerima di lokasi');
            $table->unsignedBigInteger('sender_id')->nullable()->comment('Pengirim (users)');
            $table->string('status', 20)->default('draft')->comment('draft / sent');
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('po_id')->references('id')->on('t_purchase_orders')->nullOnDelete();
            $table->foreign('category_id')->references('id')->on('m_attribute')->nullOnDelete();
            $table->foreign('customer_id')->references('id')->on('m_customer')->cascadeOnDelete();
            $table->foreign('customer_address_id')->references('id')->on('m_address')->nullOnDelete();
            $table->foreign('sender_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_delivery_note');
    }
};
