<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_net_weights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade'); 
            $table->decimal('net_weight', 10, 2); 
            $table->string('unit');              
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_net_weights');
    }
};