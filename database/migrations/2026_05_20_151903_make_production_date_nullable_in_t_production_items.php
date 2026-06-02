<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE t_production_items MODIFY COLUMN production_date DATE NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE t_production_items MODIFY COLUMN production_date DATE NOT NULL');
    }
};
