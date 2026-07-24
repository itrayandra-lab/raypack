<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE t_sekunder MODIFY COLUMN status ENUM('draft','pending','proses','selesai') NOT NULL DEFAULT 'draft'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE t_sekunder MODIFY COLUMN status ENUM('draft','proses','selesai') NOT NULL DEFAULT 'draft'");
    }
};
