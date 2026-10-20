<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Visco menyimpan histori per round: relasi ke header + round tercatat di tabel ini.
        // Baris tidak pernah dihapus; input modal N sampel = N baris (id + round yang sama).
        Schema::table('t_mixing_qc_visco', function (Blueprint $table) {
            $table->foreignId('mixing_qc_id')->nullable()->after('mixing_qc_item_id')
                ->constrained('t_mixing_qc')->nullOnDelete();
            $table->unsignedInteger('qc_round')->default(1)->after('mixing_qc_id');
        });

        // Kolom mati: tidak pernah dibaca/ditulis kode mana pun (rata-rata di hasil, rincian di visco).
        Schema::table('t_mixing_qc_item', function (Blueprint $table) {
            $table->dropColumn(['rotor', 'revs', 'angle', 'visko_1', 'visko_2', 'visko_3', 'visko_avg']);
        });

        // Backfill link visco -> header lewat item.
        DB::statement('UPDATE t_mixing_qc_visco v JOIN t_mixing_qc_item i ON i.id = v.mixing_qc_item_id JOIN t_mixing_qc h ON h.id = i.mixing_qc_id SET v.mixing_qc_id = h.id WHERE v.mixing_qc_id IS NULL');

        // Backfill round header ruahan yang sudah punya record: max record round + 1.
        DB::statement('UPDATE t_mixing_qc h SET h.qc_round = (SELECT COALESCE(MAX(r.qc_round), 0) + 1 FROM t_mixing_qc_record r WHERE r.mixing_id IS NULL AND r.batch_no = h.batch_no) WHERE h.mixing_id IS NULL AND EXISTS (SELECT 1 FROM t_mixing_qc_record r2 WHERE r2.mixing_id IS NULL AND r2.batch_no = h.batch_no)');
    }

    public function down(): void
    {
        Schema::table('t_mixing_qc_visco', function (Blueprint $table) {
            $table->dropForeign(['mixing_qc_id']);
            $table->dropColumn(['mixing_qc_id', 'qc_round']);
        });

        Schema::table('t_mixing_qc_item', function (Blueprint $table) {
            $table->decimal('rotor', 10, 2)->nullable()->after('status');
            $table->decimal('revs', 10, 2)->nullable()->after('rotor');
            $table->decimal('angle', 10, 2)->nullable()->after('revs');
            $table->decimal('visko_1', 15, 2)->nullable()->after('angle');
            $table->decimal('visko_2', 15, 2)->nullable()->after('visko_1');
            $table->decimal('visko_3', 15, 2)->nullable()->after('visko_2');
            $table->decimal('visko_avg', 15, 2)->nullable()->after('visko_3');
        });
    }
};
