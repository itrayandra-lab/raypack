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
        Schema::table('t_penimbangan_item', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved', 'rejected', 'SudahDitimbang', 'BelumDitimbang'])
                ->default('pending')
                ->change();
        });

        DB::table('t_penimbangan_item')
            ->where('status', 'pending')
            ->where('qty_actual', '>', 0)
            ->update(['status' => 'SudahDitimbang']);

        DB::table('t_penimbangan_item')
            ->where('status', 'pending')
            ->where('qty_actual', '=', 0)
            ->update(['status' => 'BelumDitimbang']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('t_penimbangan_item')
            ->whereIn('status', ['SudahDitimbang', 'BelumDitimbang'])
            ->update(['status' => 'pending']);

        Schema::table('t_penimbangan_item', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved', 'rejected'])
                ->default('pending')
                ->change();
        });
    }
};
