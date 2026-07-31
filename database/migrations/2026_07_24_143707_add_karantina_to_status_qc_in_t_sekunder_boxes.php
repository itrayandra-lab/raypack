<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE t_sekunder_boxes MODIFY COLUMN status_qc ENUM('check_qc', 'qc_pass', 'qc_fail', 'karantina') DEFAULT 'check_qc' NOT NULL");
    }

    public function down(): void
    {
        DB::statement("UPDATE t_sekunder_boxes SET status_qc = 'check_qc' WHERE status_qc = 'karantina'");
        DB::statement("ALTER TABLE t_sekunder_boxes MODIFY COLUMN status_qc ENUM('check_qc', 'qc_pass', 'qc_fail') DEFAULT 'check_qc' NOT NULL");
    }
};