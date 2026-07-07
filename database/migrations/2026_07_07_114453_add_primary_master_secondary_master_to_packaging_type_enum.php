<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE m_packaging_type MODIFY COLUMN type ENUM('Primary','Primary Master','Secondary','Secondary Master','Tertiary','Packaging Features') NOT NULL DEFAULT 'Primary'");
    }

    public function down(): void
    {
        // Convert new values back before reverting enum
        DB::table('m_packaging_type')->where('type', 'Primary Master')->update(['type' => 'Primary']);
        DB::table('m_packaging_type')->where('type', 'Secondary Master')->update(['type' => 'Secondary']);

        DB::statement("ALTER TABLE m_packaging_type MODIFY COLUMN type ENUM('Primary','Secondary','Tertiary','Packaging Features') NOT NULL DEFAULT 'Primary'");
    }
};
