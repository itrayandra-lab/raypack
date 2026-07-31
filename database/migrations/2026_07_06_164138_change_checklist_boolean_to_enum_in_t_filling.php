<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $cols = ['cl_line_clearance', 'cl_cek_bahan_pengemas', 'cl_cek_peralatan_kemas', 'cl_cek_produk_ruahan', 'cl_isi_dan_timbang'];

        foreach ($cols as $col) {
            DB::statement("ALTER TABLE t_filling CHANGE {$col} {$col} VARCHAR(20) NOT NULL DEFAULT 'belum_cek'");
        }

        foreach ($cols as $col) {
            DB::statement("UPDATE t_filling SET {$col} = CASE WHEN {$col} = '1' THEN 'sudah_cek' ELSE 'belum_cek' END");
        }

        foreach ($cols as $col) {
            DB::statement("ALTER TABLE t_filling CHANGE {$col} {$col} ENUM('belum_cek', 'sudah_cek') NOT NULL DEFAULT 'belum_cek'");
        }
    }

    public function down(): void
    {
        $cols = ['cl_line_clearance', 'cl_cek_bahan_pengemas', 'cl_cek_peralatan_kemas', 'cl_cek_produk_ruahan', 'cl_isi_dan_timbang'];

        foreach ($cols as $col) {
            DB::statement("ALTER TABLE t_filling CHANGE {$col} {$col} TINYINT(1) NOT NULL DEFAULT 0");
        }
    }
};
