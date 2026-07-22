<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE t_purchase_request_item MODIFY warehouse_status ENUM('Pending','Available','Unavailable','Skipped') DEFAULT 'Pending'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE t_purchase_request_item MODIFY warehouse_status ENUM('Pending','Available','Unavailable') DEFAULT 'Pending'");
    }
};
