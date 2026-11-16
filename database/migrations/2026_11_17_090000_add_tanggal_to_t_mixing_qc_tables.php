<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['t_mixing_qc', 't_mixing_qc_record'] as $table) {
            if (! Schema::hasColumn($table, 'tanggal')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->date('tanggal')->nullable()->after('catatan');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['t_mixing_qc', 't_mixing_qc_record'] as $table) {
            if (Schema::hasColumn($table, 'tanggal')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('tanggal');
                });
            }
        }
    }
};
