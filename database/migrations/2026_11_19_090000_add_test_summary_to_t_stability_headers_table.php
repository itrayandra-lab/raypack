<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_stability_headers', function (Blueprint $table) {
            // Ringkasan keseluruhan stabtest: titik stabtest, kemasan yang digunakan, catatan lainnya
            $table->text('test_summary')->nullable()->after('rnd_note');
        });
    }

    public function down(): void
    {
        Schema::table('t_stability_headers', function (Blueprint $table) {
            $table->dropColumn('test_summary');
        });
    }
};
