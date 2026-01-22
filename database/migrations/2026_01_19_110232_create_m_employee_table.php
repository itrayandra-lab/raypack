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
        Schema::create('m_employee', function (Blueprint $table) {
            $table->id();
            $table->string('salutation')->nullable()->comment('Gelar/Sapaan');
            $table->string('employee_id')->unique()->comment('Unique Employee ID (NIK)');
            $table->string('name')->comment('Nama Lengkap Karyawan');
            $table->foreignId('division_id')->constrained('m_division')->onDelete('cascade');
            $table->foreignId('company_id')->constrained('m_company')->onDelete('cascade');
            $table->string('phone')->nullable()->comment('Nomor Telepon Karyawan');
            $table->string('email')->nullable()->comment('Email Karyawan');
            $table->date('join_date')->comment('Tanggal Bergabung');
            $table->enum('status', ['Active', 'Resigned', 'Terminated'])->default('Active');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_employee');
    }
};
