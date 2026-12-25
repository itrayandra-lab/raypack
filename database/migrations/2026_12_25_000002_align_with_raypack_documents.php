<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Menyesuaikan struktur data dengan dokumen operasional Raypack (PQ, invoice termin, packing list Surat Jalan).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('sales_code', 20)->nullable();
            $t->string('phone', 30)->nullable();
        });
        Schema::table('products', function (Blueprint $t) {
            $t->string('image_path')->nullable();
            $t->unsignedInteger('qty_per_carton')->nullable();
        });
        Schema::table('quotations', function (Blueprint $t) {
            $t->string('subject', 200)->nullable();
            $t->text('terms')->nullable();
            $t->json('payment_schedule')->nullable();
        });
        Schema::table('quotation_items', function (Blueprint $t) {
            $t->text('specification')->nullable();
            $t->string('note', 200)->nullable();
            $t->boolean('is_option')->default(false);
        });
        Schema::table('po_customers', function (Blueprint $t) {
            $t->json('payment_schedule')->nullable();
        });
        Schema::table('invoices', function (Blueprint $t) {
            $t->string('basis', 2)->default('SJ'); // SJ = per Surat Jalan, PO = seluruh PO (ditagih per termin)
            $t->decimal('charges_amount', 15, 2)->default(0);
        });
        Schema::create('invoice_charges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->date('charged_at');
            $t->string('description', 200);
            $t->decimal('amount', 15, 2);
            $t->timestamps();
        });
        Schema::create('invoice_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->date('paid_at');
            $t->string('label', 100);
            $t->decimal('amount', 15, 2);
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::table('delivery_orders', function (Blueprint $t) {
            $t->text('notes')->nullable();
        });
        Schema::table('delivery_order_items', function (Blueprint $t) {
            $t->unsignedInteger('qty_per_carton')->nullable();
        });
        // Komponen ikutan (cap, spoon, pump) dan barang pengganti reject: tidak mengurangi sisa PO.
        Schema::create('delivery_order_extras', function (Blueprint $t) {
            $t->id();
            $t->foreignId('delivery_order_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 10);
            $t->string('description', 200);
            $t->unsignedInteger('qty');
            $t->unsignedInteger('qty_per_carton')->nullable();
            $t->timestamps();
        });

        // Pembayaran lama dipindahkan ke riwayat supaya totalnya tetap cocok.
        DB::table('invoices')->where('paid_amount', '>', 0)->orderBy('id')->each(function ($inv) {
            DB::table('invoice_payments')->insert([
                'invoice_id' => $inv->id, 'paid_at' => substr((string) $inv->updated_at, 0, 10) ?: $inv->invoice_date,
                'label' => 'Pembayaran sebelumnya', 'amount' => $inv->paid_amount,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_order_extras');
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('invoice_charges');
        Schema::table('delivery_order_items', fn (Blueprint $t) => $t->dropColumn('qty_per_carton'));
        Schema::table('delivery_orders', fn (Blueprint $t) => $t->dropColumn('notes'));
        Schema::table('invoices', fn (Blueprint $t) => $t->dropColumn(['basis', 'charges_amount']));
        Schema::table('po_customers', fn (Blueprint $t) => $t->dropColumn('payment_schedule'));
        Schema::table('quotation_items', fn (Blueprint $t) => $t->dropColumn(['specification', 'note', 'is_option']));
        Schema::table('quotations', fn (Blueprint $t) => $t->dropColumn(['subject', 'terms', 'payment_schedule']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['image_path', 'qty_per_carton']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['sales_code', 'phone']));
    }
};
