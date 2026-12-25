<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->string('invoice_number', 50)->unique();
            $t->foreignId('po_customer_id')->constrained();
            $t->date('invoice_date');
            $t->date('due_date');
            $t->decimal('subtotal', 15, 2)->default(0);
            $t->decimal('tax_amount', 15, 2)->default(0);
            $t->decimal('dp_amount', 15, 2)->default(0);
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->decimal('jis_amount', 15, 2)->default(0);
            $t->enum('payment_status', ['UNPAID', 'PARTIAL', 'PAID', 'OVERDUE'])->default('UNPAID');
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('verified_at')->nullable();
            $t->boolean('jis_disbursed')->default(false);
            $t->timestamp('jis_disbursed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('invoice_delivery_order', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->foreignId('delivery_order_id')->unique()->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_delivery_order');
        Schema::dropIfExists('invoices');
    }
};
