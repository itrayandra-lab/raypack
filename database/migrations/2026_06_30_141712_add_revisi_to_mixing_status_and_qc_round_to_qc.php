<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE t_mixing MODIFY COLUMN status ENUM('draft','proses','pending','check_qc','revisi','diterima','ditolak') NOT NULL DEFAULT 'draft'");

        Schema::table('t_mixing_qc', function (Blueprint $table) {
            $table->integer('qc_round')->default(1)->after('mixing_id');
            $table->text('catatan')->nullable()->after('note');
        });

        DB::statement("ALTER TABLE t_mixing_qc MODIFY COLUMN status ENUM('draft','pending','revisi','diterima','ditolak') NOT NULL DEFAULT 'draft'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE t_mixing MODIFY COLUMN status ENUM('draft','proses','pending','check_qc','diterima','ditolak') NOT NULL DEFAULT 'draft'");

        Schema::table('t_mixing_qc', function (Blueprint $table) {
            $table->dropColumn('qc_round');
            $table->dropColumn('catatan');
        });

        DB::statement("ALTER TABLE t_mixing_qc MODIFY COLUMN status ENUM('pending','diterima','ditolak') NOT NULL DEFAULT 'pending'");
    }
};
