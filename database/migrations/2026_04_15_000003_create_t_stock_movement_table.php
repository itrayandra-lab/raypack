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
        Schema::create('t_stock_movement', function (Blueprint $table) {
            $table->id();
            $table->date('transaction_date');
            $table->string('batch_number', 50)->nullable();
            $table->unsignedBigInteger('stock_id');
            $table->enum('movement_type', ['Masuk', 'Keluar', 'Sampling', 'Reject', 'Stok Awal']);
            $table->decimal('qty_change', 15, 3);
            $table->string('reference_no', 100)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('stock_id')
                  ->references('id')
                  ->on('t_stock')
                  ->onDelete('cascade');

            $table->foreign('created_by')
                  ->references('id')
                  ->on('users')
                  ->onDelete('set null');

            // Indexes
            $table->index('stock_id');
            $table->index('movement_type');
            $table->index('transaction_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_stock_movement');
    }
};
