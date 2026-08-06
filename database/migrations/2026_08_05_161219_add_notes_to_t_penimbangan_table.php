<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_penimbangan', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('durasi_menit');
        });
    }

    public function down(): void
    {
        Schema::table('t_penimbangan', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }
};
