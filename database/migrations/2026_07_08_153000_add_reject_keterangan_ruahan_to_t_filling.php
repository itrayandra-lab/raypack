<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_filling', function (Blueprint $table) {
            $table->decimal('reject_ruahan', 12, 3)->nullable()->after('berat_ruahan');
            $table->text('keterangan_ruahan')->nullable()->after('reject_ruahan');
        });
    }

    public function down(): void
    {
        Schema::table('t_filling', function (Blueprint $table) {
            $table->dropColumn('reject_ruahan');
            $table->dropColumn('keterangan_ruahan');
        });
    }
};
