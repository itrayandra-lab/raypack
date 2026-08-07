<?php

namespace Tests\Feature;

use App\Models\Mixing;
use App\Models\OperationActivity;
use App\Models\User;
use Tests\TestCase;

class MixingLanjutPerbaikanTest extends TestCase
{
    public function test_lanjut_perbaikan_returns_status_to_proses(): void
    {
        $user = User::first();
        $this->assertNotNull($user);

        $mixing = Mixing::find(1);
        $this->assertNotNull($mixing);

        $snapshot = $mixing->only(['status', 'step', 'completed_at', 'durasi_menit']);
        $maxActivityId = $mixing->activities()->max('id') ?? 0;

        try {
            $mixing->update(['status' => 'revisi', 'step' => 3, 'completed_at' => now()]);

            $response = $this->actingAs($user)->post(route('ppic.mixing.lanjut-perbaikan', 3));

            $response->assertRedirect(route('ppic.mixing.edit', 3));

            $mixing->refresh();
            $this->assertSame('proses', $mixing->status);
            $this->assertNull($mixing->completed_at);

            $created = $mixing->activities()->where('id', '>', $maxActivityId)->get();
            $this->assertNotEmpty($created);
            $this->assertSame('START', $created->first()->activity);
            $this->assertSame('Mulai Revisi', $created->first()->note);
        } finally {
            $mixing->activities()->where('id', '>', $maxActivityId)->delete();
            $mixing->update($snapshot);
        }
    }

    public function test_index_dropdown_uses_mulai_perbaikan_for_revisi(): void
    {
        $user = User::first();
        $this->assertNotNull($user);

        $mixing = Mixing::find(1);
        $this->assertNotNull($mixing);

        $snapshot = $mixing->only(['status', 'step', 'completed_at', 'durasi_menit']);

        try {
            $mixing->update(['status' => 'revisi', 'step' => 3, 'completed_at' => now()]);

            $response = $this->actingAs($user)->withHeader('X-Requested-With', 'XMLHttpRequest')
                ->get(route('ppic.mixing.index', ['status' => 'revisi']));

            $response->assertStatus(200);
            $data = $response->json('data');
            $this->assertIsArray($data);

            $batchNo = $mixing->productionItem->batch_no;
            $row = collect($data)->firstWhere(fn($r) => str_contains($r['batch_produksi'] ?? '', $batchNo));            $this->assertNotNull($row, 'row not found in datatable');
            $this->assertStringContainsString('Mulai Perbaikan', $row['action']);
            $this->assertStringContainsString(route('ppic.mixing.lanjut-perbaikan', 3), $row['action']);
        } finally {
            $mixing->update($snapshot);
        }
    }
}
