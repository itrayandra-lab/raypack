<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('t_penimbangan', function (Blueprint $table) {
            $table->enum('status_qc', ['revisi', 'karantina', 'release', 'reject'])
                ->nullable()
                ->after('status');
        });

        $map = [
            'menunggu_qc' => ['selesai', null],
            'revisi'      => ['selesai', 'revisi'],
            'karantina'   => ['selesai', 'karantina'],
            'release'     => ['selesai', 'release'],
            'reject'      => ['selesai', 'reject'],
        ];

        foreach (DB::table('t_penimbangan')->get() as $row) {
            if (isset($map[$row->status])) {
                [$status, $statusQc] = $map[$row->status];
                DB::table('t_penimbangan')->where('id', $row->id)->update([
                    'status'    => $status,
                    'status_qc' => $statusQc,
                ]);
            }
        }

        DB::statement("ALTER TABLE t_penimbangan MODIFY COLUMN status ENUM('draft', 'diproses', 'pending', 'selesai') NOT NULL DEFAULT 'draft'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE t_penimbangan MODIFY COLUMN status ENUM('draft', 'diproses', 'pending', 'menunggu_qc', 'revisi', 'karantina', 'release', 'reject') NOT NULL DEFAULT 'draft'");

        foreach (DB::table('t_penimbangan')->get() as $row) {
            $old = null;
            if ($row->status === 'selesai' && $row->status_qc === null) {
                $old = 'menunggu_qc';
            } elseif ($row->status === 'selesai' && in_array($row->status_qc, ['revisi', 'karantina', 'release', 'reject'], true)) {
                $old = $row->status_qc;
            }
            if ($old) {
                DB::table('t_penimbangan')->where('id', $row->id)->update(['status' => $old]);
            }
        }

        Schema::table('t_penimbangan', function (Blueprint $table) {
            $table->dropColumn('status_qc');
        });
    }
};
