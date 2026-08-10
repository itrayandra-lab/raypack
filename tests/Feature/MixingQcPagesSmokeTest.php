<?php

namespace Tests\Feature;

use App\Models\Mixing;
use App\Models\Production;
use App\Models\ProductionItem;
use App\Models\User;
use Tests\TestCase;

class MixingQcPagesSmokeTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::first();
        $this->assertNotNull($this->user, 'no user found');
    }

    private function makeQcAbleItem(): ProductionItem
    {
        $production = Production::first();
        $this->assertNotNull($production, 'no production found');

        $item = ProductionItem::create([
            'production_id' => $production->id,
            'batch_no'      => 'TEST-QC-' . uniqid(),
            'lot_total'     => 1,
            'qty'           => 1,
            'uom_id'        => $production->uom_id ?? 1,
            'production_date' => now()->toDateString(),
            'machine_id'    => $production->machine_id,
            'status'        => 'in_progress',
        ]);

        Mixing::create([
            'production_item_id' => $item->id,
            'operator_id'        => $this->user->id,
            'status'             => 'check_qc',
            'step'               => 3,
            'completed_at'       => now(),
        ]);

        return $item;
    }

    public function test_qc_index_renders(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('ppic.mixing-qc.index'));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('PPIC - QC Mixing', (string) $response->getContent());
    }

    public function test_qc_show_renders(): void
    {
        $item = $this->makeQcAbleItem();
        $response = $this->actingAs($this->user)
            ->get(route('ppic.mixing-qc.show', $item));

        $status = $response->getStatusCode();
        $this->assertSame(200, $status, (string) $response->getContent());
    }

    public function test_qc_check_renders(): void
    {
        $item = $this->makeQcAbleItem();
        $response = $this->actingAs($this->user)
            ->get(route('ppic.mixing-qc.check', $item));

        $status = $response->getStatusCode();
        $this->assertSame(200, $status, (string) $response->getContent());
    }
}
