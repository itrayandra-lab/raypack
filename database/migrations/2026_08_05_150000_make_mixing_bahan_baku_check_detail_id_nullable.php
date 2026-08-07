<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_mixing_bahan_baku', function (Blueprint $table) {
            $table->foreignId('check_detail_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('t_mixing_bahan_baku', function (Blueprint $table) {
            $table->foreignId('check_detail_id')->nullable(false)->change();
        });
    }
};
