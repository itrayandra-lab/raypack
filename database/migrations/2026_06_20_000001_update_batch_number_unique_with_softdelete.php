<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_stock', function (Blueprint $table) {
            $table->dropUnique('t_stock_batch_number_unique');
            $table->unique(['batch_number', 'deleted_at'], 't_stock_batch_number_unique');
        });
    }

    public function down(): void
    {
        Schema::table('t_stock', function (Blueprint $table) {
            $table->dropUnique('t_stock_batch_number_unique');
            $table->unique('batch_number', 't_stock_batch_number_unique');
        });
    }
};
