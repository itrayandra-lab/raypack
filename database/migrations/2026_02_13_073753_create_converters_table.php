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
        Schema::create('m_converters', function (Blueprint $table) {
            $table->id();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedBigInteger('from_currency_id')->nullable();
            $table->unsignedBigInteger('to_currency_id')->nullable();
            $table->decimal('rate', 15, 6)->nullable();
            $table->unsignedBigInteger('type_id')->nullable(); // Can be linked to an attribute if needed
            $table->timestamps();

            $table->foreign('from_currency_id')->references('id')->on('m_attribute');
            $table->foreign('to_currency_id')->references('id')->on('m_attribute');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_converters');
    }
};
