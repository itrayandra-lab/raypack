<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_prices', function (Blueprint $table) {
            $table->id();
            $table->string('context_type');
            $table->unsignedBigInteger('context_id');
            $table->decimal('start_qty', 15, 2)->default(0);
            $table->decimal('end_qty', 15, 2)->default(0);
            $table->decimal('price', 15, 2)->default(0);
            $table->string('status')->default('active');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['context_type', 'context_id']);
            $table->foreign('parent_id')->references('id')->on('m_prices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_prices');
    }
};
