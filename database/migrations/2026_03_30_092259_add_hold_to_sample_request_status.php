<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE t_sample_request MODIFY COLUMN status ENUM('new','release','reject','pending','cancel','hold') NOT NULL DEFAULT 'new'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE t_sample_request MODIFY COLUMN status ENUM('new','release','reject','pending','cancel') NOT NULL DEFAULT 'new'");
    }
};
