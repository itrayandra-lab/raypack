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
        Schema::create('m_customer', function (Blueprint $table) {
            $table->id();
            $table->string('nama_customer')->comment('Nama PT/CV atau Perorangan Client');
            $table->string('code_cust')->unique()->comment('Kode Client');
            $table->text('address')->comment('Alamat penagihan/kantor client');
            $table->foreignId('sales_pic_id')->constrained('users')->onDelete('cascade')->comment('Sales yang memegang akun');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_customer');
    }
};
