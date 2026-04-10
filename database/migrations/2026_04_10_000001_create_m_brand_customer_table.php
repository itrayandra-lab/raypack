<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_brand_customer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('m_brand')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('m_customer')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['brand_id', 'customer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_brand_customer');
    }
};
