<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_filling_qc', function (Blueprint $table) {
            $table->string('cl_tutup_kemasan', 20)->nullable()->after('checklist_data');
            $table->string('cl_hitung_jumlah_produk', 20)->nullable()->after('cl_tutup_kemasan');
            $table->string('cl_hitung_bahan_pengemas_pakai', 20)->nullable()->after('cl_hitung_jumlah_produk');
            $table->string('cl_hitung_bahan_pengemas_rusak', 20)->nullable()->after('cl_hitung_bahan_pengemas_pakai');
            $table->string('cl_berat_rata_rata', 20)->nullable()->after('cl_hitung_bahan_pengemas_rusak');
            $table->string('cl_hitung_produk_ruahan_sisa', 20)->nullable()->after('cl_berat_rata_rata');
            $table->string('cl_kembalikan_sisa_bahan_pengemas', 20)->nullable()->after('cl_hitung_produk_ruahan_sisa');
            $table->string('cl_sampling_netto_aktual', 20)->nullable()->after('cl_kembalikan_sisa_bahan_pengemas');
        });
    }

    public function down(): void
    {
        Schema::table('t_filling_qc', function (Blueprint $table) {
            $table->dropColumn([
                'cl_tutup_kemasan',
                'cl_hitung_jumlah_produk',
                'cl_hitung_bahan_pengemas_pakai',
                'cl_hitung_bahan_pengemas_rusak',
                'cl_berat_rata_rata',
                'cl_hitung_produk_ruahan_sisa',
                'cl_kembalikan_sisa_bahan_pengemas',
                'cl_sampling_netto_aktual',
            ]);
        });
    }
};