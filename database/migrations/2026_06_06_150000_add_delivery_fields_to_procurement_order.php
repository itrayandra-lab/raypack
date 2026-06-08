<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add sent_date
        Schema::table('t_procurement_order', function (Blueprint $table) {
            $table->date('sent_date')->nullable()->after('status');
        });

        // 2. Change status enum: add 'InDelivery' between 'Sent' and 'Partial'
        DB::statement("ALTER TABLE t_procurement_order MODIFY COLUMN status ENUM('Draft','Sent','InDelivery','Partial','Received','Return','Cancelled') DEFAULT 'Draft'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE t_procurement_order MODIFY COLUMN status ENUM('Draft','Sent','Partial','Received','Return','Cancelled') DEFAULT 'Draft'");
        Schema::table('t_procurement_order', function (Blueprint $table) {
            $table->dropColumn('sent_date');
        });
    }
};
