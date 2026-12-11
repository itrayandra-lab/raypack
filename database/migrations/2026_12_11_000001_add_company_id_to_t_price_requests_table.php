<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_price_requests', function (Blueprint $table) {
            // Perusahaan user saat membuat request. Dipakai untuk filter data per perusahaan.
            $table->foreignId('company_id')->nullable()->after('requested_by')->constrained('m_company')->nullOnDelete();
        });

        // Isi data lama dari perusahaan utama pembuatnya (atau perusahaan pertama bila tidak ada yang utama).
        DB::statement(
            'UPDATE t_price_requests pr
             SET pr.company_id = (
                 SELECT ac.company_id FROM t_access_company ac
                 WHERE ac.user_id = pr.requested_by
                 ORDER BY ac.is_primary DESC, ac.id ASC
                 LIMIT 1
             )
             WHERE pr.company_id IS NULL'
        );
    }

    public function down(): void
    {
        Schema::table('t_price_requests', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropColumn('company_id');
        });
    }
};
