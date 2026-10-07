<?php

namespace Tests\Feature;

use App\Models\Mixing;
use App\Models\User;
use Tests\TestCase;

class MixingQcIndexTest extends TestCase
{
    public function test_status_labels_follow_qc_flow(): void
    {
        $user = User::first();
        $this->assertNotNull($user);

        $mixing = Mixing::find(1);
        $this->assertNotNull($mixing);

        $snapshot = $mixing->only(['status', 'step', 'completed_at', 'durasi_menit']);
        $batchNo = $mixing->productionItem->batch_no;

        try {
            foreach ([
                ['check_qc', 'Selesai', 'QC: Cek QC'],
                ['revisi', 'Revisi', null],
                ['ditolak', 'Ditolak', null],
                ['diterima', 'Selesai', 'QC: Diterima'],
            ] as [$status, $expectedProcess, $expectedQcBadge]) {

                $mixing->update(['status' => $status]);

                foreach (['ppic.mixing.index' => 'status_mixing', 'ppic.mixing-qc.index' => 'status'] as $routeName => $statusKey) {
                    $response = $this->actingAs($user)->withHeader('X-Requested-With', 'XMLHttpRequest')
                        ->get(route($routeName, ['status' => $status]));

                    $response->assertStatus(200);
                    $row = collect($response->json('data'))->firstWhere(fn($r) => str_contains($r['batch_produksi'] ?? $r['informasi_produksi'] ?? '', $batchNo));
                    $this->assertNotNull($row, "row not found for $status in $routeName");
                    $statusCol = $row[$statusKey] ?? '';
                    $this->assertStringContainsString($expectedProcess, $statusCol, "process label wrong for $status in $routeName");
                    $this->assertStringNotContainsString('QC: Revisi', $statusCol, "redundant QC badge for $status in $routeName");
                    $this->assertStringNotContainsString('QC: Ditolak', $statusCol, "redundant QC badge for $status in $routeName");
                    if ($expectedQcBadge !== null) {
                        $this->assertStringContainsString($expectedQcBadge, $statusCol);
                    } else {
                        $this->assertStringNotContainsString('QC:', $statusCol, "unexpected QC badge for $status in $routeName");
                    }
                    if ($status === 'diterima') {
                        $this->assertStringContainsString('Kirim Gudang', $statusCol, "ruahan indicator missing for diterima in $routeName");
                    } else {
                        $this->assertStringNotContainsString('Kirim Gudang', $statusCol, "ruahan indicator should not show for $status in $routeName");
                    }
                }
            }
        } finally {
            $mixing->update($snapshot);
        }
    }

    public function test_cek_qc_action_only_for_check_qc_status(): void
    {
        $user = User::first();
        $this->assertNotNull($user);

        $mixing = Mixing::find(1);
        $this->assertNotNull($mixing);

        $snapshot = $mixing->only(['status', 'step', 'completed_at', 'durasi_menit']);
        $qc = $mixing->qc;
        $qcSnapshot = $qc ? $qc->only(['status']) : null;
        $batchNo = $mixing->productionItem->batch_no;

        try {
            $mixing->update(['status' => 'check_qc']);
            if ($qc) {
                $qc->update(['status' => 'draft']);
            }

            $response = $this->actingAs($user)->withHeader('X-Requested-With', 'XMLHttpRequest')
                ->get(route('ppic.mixing-qc.index', ['status' => 'check_qc']));

            $response->assertStatus(200);
            $row = collect($response->json('data'))->firstWhere(fn($r) => str_contains($r['informasi_produksi'] ?? '', $batchNo));
            $this->assertNotNull($row, 'row not found in check_qc tab');
            $this->assertStringContainsString('Cek QC', $row['action']);
            $this->assertStringContainsString(route('ppic.mixing-qc.check', 3), $row['action']);

            if ($qc && $qcSnapshot) {
                $qc->update($qcSnapshot);
            }
            $mixing->update(['status' => 'diterima']);

            $response = $this->actingAs($user)->withHeader('X-Requested-With', 'XMLHttpRequest')
                ->get(route('ppic.mixing-qc.index', ['status' => 'diterima']));

            $response->assertStatus(200);
            $row = collect($response->json('data'))->firstWhere(fn($r) => str_contains($r['informasi_produksi'] ?? '', $batchNo));
            $this->assertNotNull($row, 'row not found in diterima tab');
            $this->assertStringContainsString('Cek Ulang', $row['action']);
            $this->assertStringNotContainsString('> Cek QC', $row['action']);
            $this->assertStringContainsString('Detail', $row['action']);
        } finally {
            if ($qc && $qcSnapshot) {
                $qc->update($qcSnapshot);
            }
            $mixing->update($snapshot);
        }
    }
}
