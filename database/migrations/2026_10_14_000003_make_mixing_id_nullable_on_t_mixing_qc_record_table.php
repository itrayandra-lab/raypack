<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_mixing_qc_record', function (Blueprint $table) {
            $table->dropForeign(['mixing_id']);
        });

        DB::statement('ALTER TABLE t_mixing_qc_record MODIFY mixing_id BIGINT UNSIGNED NULL');

        Schema::table('t_mixing_qc_record', function (Blueprint $table) {
            $table->foreign('mixing_id')->references('id')->on('t_mixing')->nullOnDelete();
        });
    }

    public function down(): void
    {
        DB::statement('DELETE FROM t_mixing_qc_record WHERE mixing_id IS NULL');

        Schema::table('t_mixing_qc_record', function (Blueprint $table) {
            $table->dropForeign(['mixing_id']);
        });

        DB::statement('ALTER TABLE t_mixing_qc_record MODIFY mixing_id BIGINT UNSIGNED NOT NULL');

        Schema::table('t_mixing_qc_record', function (Blueprint $table) {
            $table->foreign('mixing_id')->references('id')->on('t_mixing')->cascadeOnDelete();
        });
    }
};
