<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_purchase_request', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 50)->unique('request_number_unique');
            $table->date('request_date');
            $table->foreignId('requester_id')->constrained('users');
            $table->enum('status', ['Draft', 'Submitted', 'Approved', 'Rejected'])->default('Draft');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('t_purchase_request_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained('t_purchase_request')->cascadeOnDelete();
            $table->string('item_type', 50); // INGREDIENT, PACKAGING, SPAREPART, OTHER, dll.
            $table->unsignedBigInteger('item_id')->nullable(); // ID dari tabel master (NULL jika custom)
            $table->string('item_name', 255)->nullable(); // Nama barang (fallback / custom)
            $table->decimal('quantity', 15, 4);
            $table->foreignId('uom_id')->constrained('m_uom');
            $table->date('required_date')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_purchase_request_item');
        Schema::dropIfExists('t_purchase_request');
    }
};
