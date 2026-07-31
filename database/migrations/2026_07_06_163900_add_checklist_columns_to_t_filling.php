<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_filling', function (Blueprint $table) {
            $table->boolean('cl_line_clearance')->default(false)->after('checklist_data');
            $table->boolean('cl_cek_bahan_pengemas')->default(false)->after('cl_line_clearance');
            $table->boolean('cl_cek_peralatan_kemas')->default(false)->after('cl_cek_bahan_pengemas');
            $table->boolean('cl_cek_produk_ruahan')->default(false)->after('cl_cek_peralatan_kemas');
            $table->boolean('cl_isi_dan_timbang')->default(false)->after('cl_cek_produk_ruahan');
            $table->timestamp('cl_checked_at')->nullable()->after('cl_isi_dan_timbang');
            $table->unsignedBigInteger('cl_checked_by')->nullable()->after('cl_checked_at');

            $table->foreign('cl_checked_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('t_filling', function (Blueprint $table) {
            $table->dropForeign(['cl_checked_by']);
            $table->dropColumn([
                'cl_line_clearance',
                'cl_cek_bahan_pengemas',
                'cl_cek_peralatan_kemas',
                'cl_cek_produk_ruahan',
                'cl_isi_dan_timbang',
                'cl_checked_at',
                'cl_checked_by',
            ]);
        });
    }
};
