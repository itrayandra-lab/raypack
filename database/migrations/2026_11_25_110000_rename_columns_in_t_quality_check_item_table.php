<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_quality_check_item', function (Blueprint $table) {
            $table->renameColumn('point_pengecekan', 'check_point');
            $table->renameColumn('standar', 'standard');
            $table->renameColumn('hasil', 'result');
        });
    }

    public function down(): void
    {
        Schema::table('t_quality_check_item', function (Blueprint $table) {
            $table->renameColumn('check_point', 'point_pengecekan');
            $table->renameColumn('standard', 'standar');
            $table->renameColumn('result', 'hasil');
        });
    }
};
