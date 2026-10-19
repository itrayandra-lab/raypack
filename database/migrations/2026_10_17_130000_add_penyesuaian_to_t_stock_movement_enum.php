<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tambah tipe movement 'Penyesuaian' untuk mencatat koreksi manual
     * qty_total / qty stok dari halaman edit (audit trail tetap sinkron).
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE t_stock_movement MODIFY COLUMN movement_type ENUM('Masuk', 'Keluar', 'Sampling', 'Reject', 'Stok Awal', 'Penyesuaian') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE t_stock_movement MODIFY COLUMN movement_type ENUM('Masuk', 'Keluar', 'Sampling', 'Reject', 'Stok Awal') NOT NULL");
    }
};
