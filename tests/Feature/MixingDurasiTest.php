<?php

namespace Tests\Feature;

use App\Models\Mixing;
use App\Models\OperationActivity;
use App\Models\User;
use Tests\TestCase;

class MixingDurasiTest extends TestCase
{
    public function test_durasi_accumulates_revision_cycles(): void
    {
        $mixing = Mixing::create([
            'production_item_id' => 3,
            'operator_id'        => 1,
            'status'             => 'proses',
            'step'               => 1,
            'started_at'         => now()->subMinutes(100),
        ]);

        try {
            $this->addActivity($mixing, 'START', now()->subMinutes(100));
            $this->addActivity($mixing, 'FINISH', now()->subMinutes(40));
            $this->addActivity($mixing, 'START', now()->subMinutes(30));

            $cycles = $mixing->durasiPerSiklus();

            $this->assertCount(2, $cycles);
            $this->assertGreaterThanOrEqual(59 * 60, $cycles[0]);
            $this->assertLessThanOrEqual(61 * 60, $cycles[0]);
            $this->assertGreaterThanOrEqual(29 * 60, $cycles[1]);
            $this->assertLessThanOrEqual(31 * 60, $cycles[1]);
            $this->assertSame(90, $mixing->durasiMenitTotal());
        } finally {
            OperationActivity::where('context_type', Mixing::class)
                ->where('context_id', $mixing->id)
                ->delete();
            $mixing->delete();
        }
    }

    public function test_detail_shows_total_duration_without_breakdown(): void
    {
        $user = User::first();
        $this->assertNotNull($user);

        $fmtDurasi = function ($seconds) {
            $dm = (int) round($seconds / 60);
            $h = intdiv($dm, 60);
            $m = $dm % 60;
            return ($h > 0 ? $h . ' jam ' : '') . $m . ' menit';
        };

        $mixing = Mixing::find(1);
        $this->assertNotNull($mixing);
        $expected = $fmtDurasi($mixing->durasiMenitTotal() * 60);

        $labels = [
            'ppic.mixing.show'   => 'Waktu Efektif',
            'ppic.mixing.detail' => 'Waktu Pengerjaan',
        ];
        foreach ($labels as $routeName => $label) {
            $content = (string) $this->actingAs($user)->get(route($routeName, 3))->getContent();
            $this->assertStringContainsString($label, $content);
            $this->assertStringContainsString($expected, $content);
            $this->assertStringNotContainsString('Revisi:', $content);
            $this->assertStringNotContainsString('+ Revisi', $content);
        }

        $contentShow = (string) $this->actingAs($user)->get(route('ppic.mixing.show', 3))->getContent();
        $this->assertStringContainsString('Log Aktivitas', $contentShow);
        $this->assertStringContainsString('Mulai Proses', $contentShow);
        $this->assertStringContainsString('Selesai', $contentShow);
    }

    private function addActivity(Mixing $mixing, string $activity, \DateTimeInterface $startedAt): void
    {
        OperationActivity::create([
            'context_type' => Mixing::class,
            'context_id'   => $mixing->id,
            'activity'     => $activity,
            'note'         => $activity === 'START' ? 'Mulai Proses' : 'Selesaikan Proses',
            'created_by'   => 1,
            'started_at'   => $startedAt,
        ]);
    }
}
