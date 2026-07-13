<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $cols = [
            'cl_tutup_kemasan',
            'cl_hitung_jumlah_produk',
            'cl_hitung_bahan_pengemas_pakai',
            'cl_hitung_bahan_pengemas_rusak',
            'cl_berat_rata_rata',
            'cl_hitung_produk_ruahan_sisa',
            'cl_kembalikan_sisa_bahan_pengemas',
        ];

        foreach ($cols as $col) {
            DB::statement("ALTER TABLE t_filling ADD {$col} ENUM('belum_cek', 'sudah_cek') NOT NULL DEFAULT 'belum_cek'");
        }
    }

    public function down(): void
    {
        $cols = [
            'cl_tutup_kemasan',
            'cl_hitung_jumlah_produk',
            'cl_hitung_bahan_pengemas_pakai',
            'cl_hitung_bahan_pengemas_rusak',
            'cl_berat_rata_rata',
            'cl_hitung_produk_ruahan_sisa',
            'cl_kembalikan_sisa_bahan_pengemas',
        ];

        foreach ($cols as $col) {
            DB::statement("ALTER TABLE t_filling DROP COLUMN {$col}");
        }
    }
};
