<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_product_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('m_products');
            $table->string('no_bpom')->nullable();
            $table->string('no_halal')->nullable();
            $table->string('no_kemenkes')->nullable();
            $table->string('status')->nullable();
            $table->string('pendaftar_bpom')->nullable();
            $table->string('name')->nullable();
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('changed_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_product_histories');
    }
};
