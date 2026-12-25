<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pembayaran yang salah catat dibatalkan, bukan dihapus, supaya jejaknya tetap ada.
        Schema::table('invoice_payments', function (Blueprint $t) {
            $t->timestamp('voided_at')->nullable();
            $t->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('void_reason', 200)->nullable();
        });

        Schema::table('po_suppliers', fn (Blueprint $t) => $t->date('received_at')->nullable());
        DB::table('po_suppliers')->where('status', 'RECEIVED')->orderBy('id')->each(
            fn ($po) => DB::table('po_suppliers')->where('id', $po->id)->update(['received_at' => substr((string) $po->updated_at, 0, 10) ?: $po->po_date])
        );

        // Jumlah dalam mata uang supplier; nilai rupiah mengikuti kurs saat bayar.
        Schema::create('supplier_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('po_supplier_id')->constrained()->cascadeOnDelete();
            $t->date('paid_at');
            $t->string('label', 100);
            $t->decimal('amount', 18, 2);
            $t->decimal('exchange_rate', 18, 4)->default(1);
            $t->decimal('amount_idr', 18, 2);
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('voided_at')->nullable();
            $t->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('void_reason', 200)->nullable();
            $t->timestamps();
        });

        // Stok awal, selisih opname, barang rusak.
        Schema::create('stock_adjustments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->date('adjusted_at');
            $t->integer('qty');
            $t->string('reason', 200);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('user_name', 100);
            $t->string('action', 20);
            $t->string('subject_type', 50)->index();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('label', 200);
            $t->json('changes')->nullable();
            $t->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('supplier_payments');
        Schema::table('po_suppliers', fn (Blueprint $t) => $t->dropColumn('received_at'));
        Schema::table('invoice_payments', function (Blueprint $t) {
            $t->dropConstrainedForeignId('voided_by');
            $t->dropColumn(['voided_at', 'void_reason']);
        });
    }
};
