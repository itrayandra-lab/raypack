<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_sekunder_boxes', function (Blueprint $table) {
            $table->decimal('qty_keluar', 15, 2)->default(0)->after('qty_dus');
        });
    }

    public function down(): void
    {
        Schema::table('t_sekunder_boxes', function (Blueprint $table) {
            $table->dropColumn('qty_keluar');
        });
    }
};
