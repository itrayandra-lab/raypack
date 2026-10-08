<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_receipts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_log_id')->unique();
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->string('receipt_no')->unique();
            $table->unsignedInteger('sequence')->default(1);
            $table->unsignedSmallInteger('year');
            $table->string('received_from');
            $table->text('for_payment')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->date('issued_date');
            $table->string('verify_code', 64)->unique();
            $table->string('signed_by')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();

            $table->foreign('payment_log_id')->references('id')->on('t_payment_logs')->onDelete('cascade');
            $table->foreign('invoice_id')->references('id')->on('t_invoices')->onDelete('cascade');
            $table->foreign('supplier_id')->references('id')->on('m_supplier')->onDelete('set null');

            $table->index(['supplier_id', 'year', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_receipts');
    }
};
