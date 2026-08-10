<?php

namespace Tests\Feature;

use App\Models\Mixing;
use App\Models\MixingProcedureTracking;
use App\Models\User;
use Tests\TestCase;

class MixingDetailSmokeTest extends TestCase
{
    public function test_detail_renders_for_item_3(): void
    {
        $user = User::first();
        $this->assertNotNull($user, 'no user found');

        $mixing = Mixing::find(1);
        $this->assertNotNull($mixing);
        $mixingSnapshot = $mixing->only(['status', 'step', 'completed_at', 'durasi_menit']);

        $trackings = MixingProcedureTracking::where('mixing_id', 1)->orderBy('id')->get();
        $this->assertNotEmpty($trackings);

        $snapshot = $trackings->map->only([
            'procedure_status', 'temp', 'waktu', 'speed', 'is_done', 'done_at',
        ])->all();

        try {
            $mixing->update(['status' => 'check_qc']);
            $trackings->get(0)->update(['procedure_status' => 'in_progress', 'temp' => 55, 'waktu' => 20, 'speed' => 300, 'is_done' => false, 'done_at' => null]);
            $trackings->get(1)->update(['procedure_status' => 'done', 'temp' => 44, 'waktu' => 20, 'speed' => 300, 'is_done' => true, 'done_at' => now()]);
            $trackings->get(2)->update(['procedure_status' => 'done', 'temp' => 34, 'waktu' => 20, 'speed' => 300, 'is_done' => true, 'done_at' => now()]);
            $trackings->get(3)->update(['procedure_status' => 'done', 'temp' => 34, 'waktu' => 24, 'speed' => 300, 'is_done' => true, 'done_at' => now()]);
            $trackings->get(4)->update(['procedure_status' => 'pending', 'temp' => null, 'waktu' => null, 'speed' => null, 'is_done' => false, 'done_at' => null]);

            $response = $this->actingAs($user)
                ->get(route('ppic.mixing.detail', 3));

            $status = $response->getStatusCode();
            $content = (string) $response->getContent();

            $this->assertSame(200, $status);
            $this->assertStringContainsString('LCA/0001/03A/040526', $content);
            $this->assertStringContainsString('Deodorant Spray Baby Fresh', $content);
            $this->assertStringContainsString('Edit Data Mixing', $content);
            $this->assertStringContainsString(route('ppic.mixing.show', 3), $content);
            $this->assertStringContainsString('Temperatur', $content);
            $this->assertStringContainsString("\xC2\xB0C", $content);
            $this->assertStringContainsString('menit', $content);
            $this->assertStringContainsString('rpm', $content);
            $this->assertStringContainsString('Diproses', $content);
            $this->assertStringContainsString('Selesai', $content);
            $this->assertStringContainsString('Belum', $content);
            $this->assertStringContainsString('Prosedur Tambahan / Perbaikan', $content);
        } finally {
            foreach ($trackings as $i => $tracking) {
                $tracking->update($snapshot[$i]);
            }
            $mixing->update($mixingSnapshot);
        }
    }
}
