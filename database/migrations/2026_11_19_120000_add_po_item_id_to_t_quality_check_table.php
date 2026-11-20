<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * QC produk jadi dicek per produk: satu no batch produksi bisa memuat beberapa item PO
 * (t_production_po_items.po_item_id) dengan produk/netto berbeda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_quality_check', function (Blueprint $table) {
            $table->unsignedBigInteger('po_item_id')->nullable()->after('context_id');
            $table->index(['context_type', 'context_id', 'po_item_id'], 't_quality_check_ctx_po_idx');
        });
    }

    public function down(): void
    {
        Schema::table('t_quality_check', function (Blueprint $table) {
            $table->dropIndex('t_quality_check_ctx_po_idx');
            $table->dropColumn('po_item_id');
        });
    }
};
