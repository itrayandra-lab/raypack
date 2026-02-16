<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_product_approval_signoffs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_approval_id');
            $table->enum('role', ['rnd', 'marketing', 'customer']);
            $table->enum('sign_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->unsignedBigInteger('signed_by')->nullable()->comment('User ID yang menandatangani');
            $table->string('signed_name')->nullable()->comment('Nama penandatangan (untuk customer eksternal)');
            $table->string('verification_code', 100)->nullable()->comment('Kode verifikasi digital signature');
            $table->datetime('signed_at')->nullable();
            $table->text('note')->nullable();
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();

            $table->foreign('product_approval_id')->references('id')->on('t_product_approval')->cascadeOnDelete();
            $table->foreign('signed_by')->references('id')->on('users')->nullOnDelete();

            $table->unique(['product_approval_id', 'role']);
            $table->index('role');
            $table->index('verification_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_product_approval_signoffs');
    }
};
