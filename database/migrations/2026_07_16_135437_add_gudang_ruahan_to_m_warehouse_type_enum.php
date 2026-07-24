<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE m_warehouse MODIFY COLUMN type ENUM(
            'Raw Material',
            'Finished Goods',
            'Packaging',
            'Work In Process',
            'Bulk',
            'Gudang Ruahan'
        ) NOT NULL DEFAULT 'Raw Material'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE m_warehouse MODIFY COLUMN type ENUM(
            'Raw Material',
            'Finished Goods',
            'Packaging',
            'Work In Process'
        ) NOT NULL");
    }
};