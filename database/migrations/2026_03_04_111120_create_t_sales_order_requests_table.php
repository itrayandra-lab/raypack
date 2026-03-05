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
        Schema::create('t_sales_order_requests', function (Blueprint $table) {
            $table->id();
            
            // Relasi ke tabel induk t_sales_orders
            $table->foreignId('sales_order_id')
                ->constrained('t_sales_orders')
                ->onDelete('cascade');

            // Jenis & Status Request (Attribute ID)
            $table->unsignedBigInteger('request_type')->comment('Attribute ID (TYP_REQUEST)');
            $table->unsignedBigInteger('request_status')->comment('Attribute ID (STS_REQUEST)');
            
            $table->text('reason')->nullable();

            // Tracking User (Semua ke tabel users)
            $table->foreignId('requested_by')->constrained('users');
            
            $table->foreignId('reviewed_by')->nullable()->comment('General reviewer or Finance')->constrained('users');
            $table->timestamp('reviewed_at')->nullable();

            // Approvals - Finance
            $table->foreignId('approved_by_finance')->nullable()->constrained('users');
            $table->timestamp('approved_at_finance')->nullable();

            // Approvals - PPIC
            $table->foreignId('approved_by_ppic')->nullable()->constrained('users');
            $table->timestamp('approved_at_ppic')->nullable();

            // Approvals - Regis
            $table->foreignId('approved_by_regis')->nullable()->constrained('users');
            $table->timestamp('approved_at_regis')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_sales_order_requests');
    }
};