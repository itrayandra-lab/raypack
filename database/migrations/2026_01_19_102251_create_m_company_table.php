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
        Schema::create('m_company', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->comment('Nama resmi perusahaan');
            $table->string('code', 10)->unique()->comment('Kode singkat perusahaan');
            $table->text('address')->comment('Alamat lengkap kantor/pabrik');
            $table->string('npwp', 20)->nullable()->comment('Nomor NPWP perusahaan');
            $table->string('phone', 20)->nullable()->comment('Nomor telepon resmi perusahaan');
            $table->string('email')->nullable()->comment('Email korespondensi resmi');
            $table->string('logo_path')->nullable()->comment('Path file logo perusahaan');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_company');
    }
};
