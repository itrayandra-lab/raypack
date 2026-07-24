<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE t_purchase_request_item MODIFY warehouse_status ENUM('Pending','Available','Unavailable','Skipped') DEFAULT 'Pending'");

        DB::table('t_purchase_request_item')->whereNull('warehouse_status')->orWhere('warehouse_status', 'Pending')->update(['warehouse_status' => 'Skipped']);
    }

    public function down(): void
    {
        DB::table('t_purchase_request_item')->where('warehouse_status', 'Skipped')->update(['warehouse_status' => 'Pending']);

        DB::statement("ALTER TABLE t_purchase_request_item MODIFY warehouse_status ENUM('Pending','Available','Unavailable') DEFAULT 'Pending'");
    }
};
