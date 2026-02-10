<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Ubah kolom status_delivery dari ENUM dengan 4 nilai menjadi 5 nilai (tambah 'revision')
        DB::statement("ALTER TABLE `t_sample_delivery` MODIFY `status_delivery` ENUM('draft','sent','received','revision','cancelled') NOT NULL DEFAULT 'draft' COMMENT 'Status Pengiriman'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kembalikan ke ENUM dengan 4 nilai (hapus 'revision')
        DB::statement("ALTER TABLE `t_sample_delivery` MODIFY `status_delivery` ENUM('draft','sent','received','cancelled') NOT NULL DEFAULT 'draft' COMMENT 'Status Pengiriman'");
    }
};
