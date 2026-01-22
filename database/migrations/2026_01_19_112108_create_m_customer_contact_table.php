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
        Schema::create('m_customer_contact', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('m_customer')->onDelete('cascade');
            $table->string('salutation')->nullable()->comment('Sapaan');
            $table->string('pic_name')->comment('Nama PIC Client');
            $table->string('position')->comment('Jabatan');
            $table->string('phone')->comment('WhatsApp/Telepon PIC');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_customer_contact');
    }
};
