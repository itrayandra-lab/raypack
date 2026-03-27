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
        Schema::create('t_invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('po_id')->nullable();
            $table->unsignedBigInteger('bank_account_id')->nullable(); // Points to m_bank_account
            $table->unsignedBigInteger('tax_attribute_id')->nullable();
            $table->string('invoice_no');
            $table->enum('type', ['PROFORMA', 'FINAL']);
            $table->boolean('is_ppn')->default(0);
            $table->decimal('tax_rate_value', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->decimal('total_paid', 15, 2)->default(0);
            $table->decimal('unpaid_balance', 15, 2)->default(0);
            $table->timestamps();

            $table->foreign('po_id')->references('id')->on('t_purchase_orders')->onDelete('set null');
            $table->foreign('bank_account_id')->references('id')->on('m_bank_account')->onDelete('set null');
            $table->foreign('tax_attribute_id')->references('id')->on('m_attribute')->onDelete('set null');
        });

        Schema::create('t_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_id');
            $table->string('description');
            $table->decimal('netto', 15, 2)->default(0);
            $table->decimal('qty', 15, 2)->default(0);
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->timestamps();

            $table->foreign('invoice_id')->references('id')->on('t_invoices')->onDelete('cascade');
        });

        Schema::create('t_payment_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_id');
            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->string('evidence_file')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->foreign('invoice_id')->references('id')->on('t_invoices')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_payment_logs');
        Schema::dropIfExists('t_invoice_items');
        Schema::dropIfExists('t_invoices');
    }
};
