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
        Schema::create('t_sample_delivery', function (Blueprint $table) {
            $table->id();
            $table->string('sj_no')->unique()->comment('Nomor Surat Jalan');
            $table->date('delivery_date')->comment('Tanggal Pengiriman');
            $table->foreignId('customer_id')->constrained('m_customer')->comment('FK to m_customer');
            $table->foreignId('sender_id')->constrained('m_employee')->comment('FK to m_employee (Staff Pengirim)');
            $table->string('receiver_name')->comment('Nama Penerima (Free Text)');
            $table->enum('status_delivery', ['draft', 'sent', 'received', 'cancelled'])->default('draft')->comment('Status Pengiriman');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_sample_delivery');
    }
};