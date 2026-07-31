<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_mixing', function (Blueprint $table) {
            $table->decimal('berat_ruahan_aktual', 15, 3)->nullable()->after('speed');
        });
    }

    public function down(): void
    {
        Schema::table('t_mixing', function (Blueprint $table) {
            $table->dropColumn('berat_ruahan_aktual');
        });
    }
};
