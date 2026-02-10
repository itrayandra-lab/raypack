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
        // Ubah kolom status dari ENUM ke VARCHAR
        DB::statement("ALTER TABLE `t_formula_specification` MODIFY `status` VARCHAR(50) NOT NULL DEFAULT 'process' COMMENT 'Status Pengerjaan'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kembalikan ke ENUM jika rollback
        DB::statement("ALTER TABLE `t_formula_specification` MODIFY `status` ENUM('finish','process','rejected','pending') NOT NULL DEFAULT 'process' COMMENT 'Status Pengerjaan'");
    }
};
