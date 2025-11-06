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
        Schema::create('delivery_notes', function (Blueprint $table) {
            $table->id();
            $table->string('delivery_number', 50)->unique(); 
            $table->date('date');
            $table->unsignedBigInteger('customer_id');
            $table->string('address')->nullable();
            $table->string('sender')->nullable();
            $table->string('receiver')->nullable();
            $table->enum('status', ['Delivery', 'Draft'])->default('Delivery');
            $table->string('delivery_code')->nullable();
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_notes');
    }
};
