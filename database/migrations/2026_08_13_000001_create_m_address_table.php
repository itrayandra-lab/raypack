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
        Schema::create('m_address', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('m_customer')->onDelete('cascade')->comment('FK ke m_customer');
            $table->string('name')->comment('Nama/label alamat, mis. Alamat Kantor atau Gudang');
            $table->string('phone_number')->nullable()->comment('No. telepon penerima untuk alamat pengiriman');
            $table->text('address')->comment('Alamat lengkap pengiriman');
            $table->boolean('is_primary')->default(false)->comment('Alamat pengiriman utama');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_address');
    }
};
