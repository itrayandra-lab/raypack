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
        Schema::create('m_brand', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('m_customer')->onDelete('cascade');
            $table->string('brand_name')->comment('Nama Brand');
            $table->string('brand_code')->comment('Kode Brand');
            $table->string('haki_number')->nullable()->comment('Nomor HAKI');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_brand');
    }
};
