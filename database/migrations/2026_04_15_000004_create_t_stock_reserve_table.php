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
        Schema::create('t_stock_reserve', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stock_id');
            $table->decimal('qty_number', 15, 3);
            $table->unsignedBigInteger('requester_id')->nullable();
            $table->enum('status', ['Pending', 'Consumed', 'Cancelled'])->default('Pending');
            $table->string('reference_no', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->foreign('stock_id')
                  ->references('id')
                  ->on('t_stock')
                  ->onDelete('cascade');

            $table->foreign('requester_id')
                  ->references('id')
                  ->on('users')
                  ->onDelete('set null');

            // Indexes
            $table->index('stock_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_stock_reserve');
    }
};
