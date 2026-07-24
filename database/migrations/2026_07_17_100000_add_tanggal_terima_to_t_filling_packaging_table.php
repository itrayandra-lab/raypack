<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_filling_packaging', function (Blueprint $table) {
            $table->date('tanggal_terima')->nullable()->after('batch_no');
        });
    }

    public function down(): void
    {
        Schema::table('t_filling_packaging', function (Blueprint $table) {
            $table->dropColumn('tanggal_terima');
        });
    }
};
