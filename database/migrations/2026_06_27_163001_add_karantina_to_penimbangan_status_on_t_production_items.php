<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE t_production_items MODIFY COLUMN penimbangan_status ENUM('draft', 'diproses', 'pending', 'menunggu_qc', 'revisi', 'karantina', 'release', 'reject') DEFAULT 'draft'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE t_production_items MODIFY COLUMN penimbangan_status ENUM('draft', 'diproses', 'pending', 'menunggu_qc', 'revisi', 'release', 'reject') DEFAULT 'draft'");
    }
};
