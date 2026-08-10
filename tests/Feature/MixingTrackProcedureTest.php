<?php

namespace Tests\Feature;

use App\Models\MixingProcedureTracking;
use App\Models\User;
use Tests\TestCase;

class MixingTrackProcedureTest extends TestCase
{
    public function test_track_procedure_updates_status_and_values(): void
    {
        $user = User::first();
        $this->assertNotNull($user);

        $tracking = MixingProcedureTracking::where('mixing_id', 1)->orderBy('id')->first();
        $this->assertNotNull($tracking);

        $response = $this->actingAs($user)->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->post(route('ppic.mixing.track-procedure', 3), [
                'tracking_id'      => $tracking->id,
                'procedure_status' => 'in_progress',
                'temp'             => 55,
                'waktu'            => 20,
                'speed'            => 300,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success'          => true,
            'procedure_status' => 'in_progress',
        ]);

        $tracking->refresh();
        $this->assertSame('in_progress', $tracking->procedure_status);
        $this->assertSame('55', (string) $tracking->temp);
        $this->assertSame('20', (string) $tracking->waktu);
        $this->assertSame('300', (string) $tracking->speed);
    }
}
