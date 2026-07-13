<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_filling_sampling', function (Blueprint $table) {
            $table->string('keterangan', 255)->nullable()->after('netto_aktual');
        });
    }

    public function down(): void
    {
        Schema::table('t_filling_sampling', function (Blueprint $table) {
            $table->dropColumn('keterangan');
        });
    }
};