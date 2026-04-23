<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('t_goods_receipts')) {
            Schema::create('t_goods_receipts', function (Blueprint $table) {
                $table->id();
                $table->string('receipt_number')->unique();
                $table->string('destination');
                $table->date('received_date');
                $table->string('delivery_note')->nullable();
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->string('attachment_file')->nullable();
                $table->string('sender_name')->nullable();
                $table->text('notes')->nullable();
                $table->string('status')->default('draft'); // draft, confirmed
                $table->unsignedBigInteger('created_by_id')->nullable();
                $table->unsignedBigInteger('updated_by_id')->nullable();
                $table->timestamps();

                $table->foreign('supplier_id')->references('id')->on('m_supplier');
                $table->foreign('customer_id')->references('id')->on('m_customer');
                $table->foreign('created_by_id')->references('id')->on('users');
                $table->foreign('updated_by_id')->references('id')->on('users');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('t_goods_receipts');
    }
};
