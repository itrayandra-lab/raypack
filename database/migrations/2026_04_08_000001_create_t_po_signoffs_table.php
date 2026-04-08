<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_po_signoffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('t_purchase_orders')->onDelete('cascade');
            $table->string('role');
            $table->enum('sign_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('signed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->string('signed_name')->nullable()->comment('Nama penandatangan (untuk pihak eksternal)');
            $table->string('verification_code', 100)->nullable()->comment('Kode verifikasi digital signature');
            $table->datetime('signed_at')->nullable();
            $table->text('note')->nullable();
            $table->smallInteger('order')->unsigned()->default(0);
            $table->timestamps();

            $table->unique(['purchase_order_id', 'role']);
            $table->index('role');
            $table->index('verification_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_po_signoffs');
    }
};
