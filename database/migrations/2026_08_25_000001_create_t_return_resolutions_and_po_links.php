<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Link PO pengganti ke PO asal + return penyebabnya
        Schema::table('t_procurement_order', function (Blueprint $table) {
            $table->unsignedBigInteger('original_po_id')->nullable()->after('created_by');
            $table->unsignedBigInteger('source_return_id')->nullable()->after('original_po_id');
            $table->index('original_po_id');
            $table->index('source_return_id');
        });

        // Keputusan supplier atas barang yang diretur
        Schema::create('t_return_resolutions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('retur_barang_id');
            $table->unsignedBigInteger('retur_barang_item_id');
            $table->enum('resolution_type', ['Replacement', 'Refund', 'NoAction']);
            // qty dalam satuan batch stok (gr/ml) — konsisten dengan t_retur_barang_item.qty_retur
            $table->decimal('qty', 16, 4)->default(0);
            $table->decimal('refund_amount', 15, 2)->nullable();
            $table->unsignedBigInteger('replacement_po_id')->nullable();
            $table->string('notes', 500)->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index('retur_barang_id');
            $table->index('retur_barang_item_id');
            $table->index('replacement_po_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_return_resolutions');
        Schema::table('t_procurement_order', function (Blueprint $table) {
            $table->dropIndex(['original_po_id']);
            $table->dropIndex(['source_return_id']);
            $table->dropColumn(['original_po_id', 'source_return_id']);
        });
    }
};
