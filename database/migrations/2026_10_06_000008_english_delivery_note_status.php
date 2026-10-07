<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('t_delivery_note')->where('status', 'gudang')->update(['status' => 'warehouse']);
        DB::table('t_delivery_note')->where('status', 'penerima')->update(['status' => 'received']);
    }

    public function down(): void
    {
        DB::table('t_delivery_note')->where('status', 'warehouse')->update(['status' => 'gudang']);
        DB::table('t_delivery_note')->where('status', 'received')->update(['status' => 'penerima']);
    }
};
