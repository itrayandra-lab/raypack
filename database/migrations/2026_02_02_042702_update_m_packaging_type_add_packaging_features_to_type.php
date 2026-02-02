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
        DB::statement("ALTER TABLE m_packaging_type MODIFY COLUMN type ENUM('Primary', 'Secondary', 'Packaging Features') NOT NULL DEFAULT 'Primary'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE m_packaging_type MODIFY COLUMN type ENUM('Primary', 'Secondary') NOT NULL DEFAULT 'Primary'");
    }
};
