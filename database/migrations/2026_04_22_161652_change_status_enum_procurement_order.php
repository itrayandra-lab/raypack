<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE t_procurement_order MODIFY COLUMN status ENUM('Draft','Sent','Partial','Received','Return','Cancelled') DEFAULT 'Draft'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE t_procurement_order MODIFY COLUMN status ENUM('Draft','Sent','Open','Closed','Cancelled') DEFAULT 'Draft'");
    }
};
