<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_bank', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name');
            $table->string('bank_code')->unique()->nullable()->comment('Kode bank (e.g. BCA, BNI, BRI)');
            $table->string('swift_code')->nullable()->comment('SWIFT/BIC code untuk transfer internasional');
            $table->enum('status', ['Active', 'Inactive'])->default('Active');
            $table->timestamps();
        });

        // Pivot table: bank accounts for any entity (polymorphic-style)
        Schema::create('m_bank_account', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_id')->constrained('m_bank')->onDelete('cascade');
            $table->string('accountable_type')->comment('Model class: Customer, Supplier, Company, Employee');
            $table->unsignedBigInteger('accountable_id')->comment('ID dari entity terkait');
            $table->string('account_number');
            $table->string('account_name')->comment('Nama pemilik rekening');
            $table->string('branch')->nullable()->comment('Cabang bank');
            $table->boolean('is_primary')->default(false)->comment('Rekening utama');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['accountable_type', 'accountable_id'], 'bank_account_accountable_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_bank_account');
        Schema::dropIfExists('m_bank');
    }
};
