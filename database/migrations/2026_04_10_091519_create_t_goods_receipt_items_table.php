<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('t_goods_receipt_items')) {
            Schema::create('t_goods_receipt_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('goods_receipt_id')->constrained('t_goods_receipts')->onDelete('cascade');
                $table->string('description');
                $table->decimal('netto', 15, 3)->nullable();
                $table->decimal('qty', 15, 3);
                $table->foreignId('unit_id')->nullable()->constrained('m_uom')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->string('attachment')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('t_goods_receipt_items');
    }
};
