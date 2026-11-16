<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Isi nomor HPP (HPPMMYY-NNN) untuk HPP lama yang belum punya nomor, urut sesuai tanggal dibuat. */
    public function up(): void
    {
        $rows = DB::table('t_hpp_calculations')
            ->whereNull('hpp_no')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'created_at']);

        foreach ($rows as $row) {
            $date = \Carbon\Carbon::parse($row->created_at);
            $period = $date->format('my');

            DB::transaction(function () use ($row, $period) {
                $seqTable = DB::table('t_hpp_sequences');
                if (! $seqTable->where('period', $period)->exists()) {
                    $start = (int) (DB::table('t_hpp_calculations')
                        ->where('hpp_no', 'like', 'HPP' . $period . '-%')
                        ->pluck('hpp_no')
                        ->map(fn ($no) => (int) substr($no, strlen('HPP' . $period . '-')))
                        ->max() ?? 0);
                    $seqTable->insert(['period' => $period, 'last_no' => $start]);
                }

                $current = (int) $seqTable->where('period', $period)->lockForUpdate()->value('last_no');
                $next = $current + 1;
                $seqTable->where('period', $period)->update(['last_no' => $next]);

                DB::table('t_hpp_calculations')->where('id', $row->id)->update([
                    'hpp_no' => 'HPP' . $period . '-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT),
                ]);
            });
        }
    }

    public function down(): void
    {
        // Tidak dibalik: nomor yang sudah diberikan tetap dipertahankan.
    }
};
