<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Produk jadi (FinishGoodItem) langsung dari sekunder ke gudang
     * tanpa QC gudang: set status_qc = Release untuk stok yang sudah ada.
     */
    public function up(): void
    {
        DB::table('t_stock')
            ->where('item_type', 'FinishGoodItem')
            ->where('warehouses_category', 'Gudang Produk Jadi')
            ->whereNull('deleted_at')
            ->update(['status_qc' => 'Release']);
    }

    public function down(): void
    {
        // Tidak dikembalikan (status QC sebelumnya tidak tercatat).
    }
};
