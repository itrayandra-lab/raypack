<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_cash_flows', function (Blueprint $table) {
            $table->id();

            // Polymorphic
            $table->string('cashflowable_type');
            $table->unsignedBigInteger('cashflowable_id');

            // Divisi
            $table->foreignId('division_id')->constrained('m_division');

            // Debit / Kredit
            $table->string('flow_type'); // 'debit' (uang masuk) / 'credit' (uang keluar)

            // Kategori transaksi
            $table->string('category'); // 'debt', 'payment', 'settlement', 'additional_cost', 'return'

            // Metode pembayaran (string langsung)
            $table->string('payment_method')->nullable(); // 'transfer_bank', 'cash', 'kartu_kredit', 'cek', 'giro'

            // Rekening spesifik (opsional)
            $table->foreignId('bank_account_id')->nullable()->constrained('m_bank_account');

            // Nominal
            $table->decimal('amount', 15, 2);

            // Bukti bayar
            $table->string('evidence_file')->nullable();

            // Keterangan
            $table->text('description')->nullable();

            // Tanggal transaksi
            $table->date('transaction_date');

            // Status
            $table->string('status')->default('pending'); // 'pending', 'verified', 'cancelled'
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users');

            // Audit
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');

            $table->timestamps();

            // Indexes
            $table->index(['cashflowable_type', 'cashflowable_id']);
            $table->index('division_id');
            $table->index('flow_type');
            $table->index('category');
            $table->index('status');
            $table->index('transaction_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_cash_flows');
    }
};
