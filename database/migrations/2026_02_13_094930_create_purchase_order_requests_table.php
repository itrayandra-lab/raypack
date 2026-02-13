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
        Schema::create('t_purchase_order_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('t_purchase_orders')->onDelete('cascade');
            $table->enum('type', ['edit', 'cancel']);
            $table->text('reason');
            $table->foreignId('status_id')->constrained('m_attribute'); // From STS_REQUEST
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_purchase_order_requests');
    }
};
