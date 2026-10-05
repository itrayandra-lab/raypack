<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE t_purchase_orders MODIFY customer_id bigint unsigned NULL DEFAULT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE t_purchase_orders MODIFY customer_id bigint unsigned NOT NULL');
    }
};
