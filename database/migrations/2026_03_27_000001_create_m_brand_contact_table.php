<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_brand_contact', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('m_brand')->onDelete('cascade');
            $table->foreignId('contact_id')->constrained('m_customer_contact')->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_brand_contact');
    }
};
