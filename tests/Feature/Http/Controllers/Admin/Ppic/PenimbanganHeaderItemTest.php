<?php

namespace Tests\Feature\Http\Controllers\Admin\Ppic;

use App\Models\PenimbanganItem;
use App\Models\ProductionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PenimbanganHeaderItemTest extends TestCase
{
    use DatabaseTransactions;

    protected User $ppicUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ppicUser = User::find(10);
        $this->assertNotNull($this->ppicUser, 'PPIC user (id=10) harus ada di DB dev.');
    }

    public function test_proses_page_renders_bahan_list(): void
    {
        $item = ProductionItem::find(3);
        $this->assertNotNull($item);

        $response = $this->actingAs($this->ppicUser)
            ->get(route('ppic.produksi.penimbangan.proses', $item->id));

        $response->assertStatus(200);
        $response->assertSee('Nama Bahan');
        $response->assertSee('TAWAS');
    }

    public function test_detail_page_renders(): void
    {
        $item = ProductionItem::find(3);
        $this->assertNotNull($item);

        $response = $this->actingAs($this->ppicUser)
            ->get(route('ppic.penimbangan.detail', $item->id));

        $response->assertStatus(200);
        $response->assertSee('Detail Penimbangan');
        $response->assertSee('TAWAS');
    }

    public function test_store_saves_without_finishing(): void
    {
        $item = ProductionItem::find(3);
        $this->assertNotNull($item);

        $stockIds = PenimbanganItem::where('production_item_id', $item->id)
            ->orderBy('id')
            ->pluck('stock_id')
            ->all();
        $this->assertNotEmpty($stockIds);

        $qtyActuals = array_map(fn ($s) => 123.5, $stockIds);

        $finishBefore = $item->penimbangan?->activities()->where('activity', 'FINISH')->count() ?? 0;

        $item->penimbangan()->update([
            'status'       => 'diproses',
            'started_at'   => now()->subMinutes(10),
            'completed_at' => null,
        ]);

        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.produksi.penimbangan.store', $item->id), [
                'stock_id'   => $stockIds,
                'qty_actual' => $qtyActuals,
            ]);

        $response->assertRedirect(route('ppic.penimbangan.index'));

        $item->refresh();
        $job = $item->penimbangan;
        $this->assertNotNull($job);
        $this->assertSame('diproses', $job->status);
        $this->assertNull($job->completed_at);
        $this->assertSame(
            $finishBefore,
            $job->activities()->where('activity', 'FINISH')->count()
        );
    }

    public function test_finish_completes_penimbangan(): void
    {
        $item = ProductionItem::find(3);
        $this->assertNotNull($item);

        $stockIds = PenimbanganItem::where('production_item_id', $item->id)
            ->orderBy('id')
            ->pluck('stock_id')
            ->all();
        $this->assertNotEmpty($stockIds);

        $item->penimbangan()->update([
            'status'       => 'diproses',
            'started_at'   => now()->subMinutes(30),
            'completed_at' => null,
        ]);

        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.produksi.penimbangan.finish', $item->id), [
                'stock_id'   => $stockIds,
                'qty_actual' => array_map(fn ($s) => 99, $stockIds),
            ]);

        $response->assertRedirect(route('ppic.penimbangan.index'));

        $item->refresh();
        $job = $item->penimbangan;
        $this->assertNotNull($job);
        $this->assertSame('selesai', $job->status);
        $this->assertNull($job->status_qc);
        $this->assertNotNull($job->completed_at);
        $this->assertSame('FINISH', $job->activities()->orderByDesc('id')->first()->activity);
    }

    public function test_qc_approved_releases_batch(): void
    {
        $item = ProductionItem::find(3);
        $this->assertNotNull($item);
        $item->penimbangan()->update([
            'status'       => 'selesai',
            'status_qc'    => null,
            'started_at'   => now()->subMinutes(30),
            'completed_at' => now(),
        ]);

        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.penimbangan.qc.update', $item->id), [
                'status'   => 'approved',
                'qc_notes' => 'ok',
            ]);

        $response->assertRedirect(route('ppic.penimbangan.qc.index'));

        $item->refresh();
        $this->assertSame('selesai', $item->penimbangan->status);
        $this->assertSame('release', $item->penimbangan->status_qc);
        $this->assertSame(
            'SudahDitimbang',
            PenimbanganItem::where('production_item_id', $item->id)->orderBy('id')->first()->status
        );
        $this->assertNotNull(
            PenimbanganItem::where('production_item_id', $item->id)->orderBy('id')->first()->qc_id
        );
    }

    public function test_tandai_ditimbang_saves_qty_and_status_immediately(): void
    {
        $item = ProductionItem::find(3);
        $this->assertNotNull($item);

        $stockId = PenimbanganItem::where('production_item_id', $item->id)
            ->orderBy('id')
            ->value('stock_id');
        $this->assertNotNull($stockId);

        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.produksi.penimbangan.tandai', $item->id), [
                'stock_id'   => $stockId,
                'qty_actual' => 321,
                'is_weighed' => 1,
            ], ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertOk();
        $response->assertJson(['success' => true, 'status' => 'SudahDitimbang']);

        $pi = PenimbanganItem::where('production_item_id', $item->id)
            ->where('stock_id', $stockId)
            ->first();
        $this->assertNotNull($pi);
        $this->assertSame('SudahDitimbang', $pi->status);
        $this->assertSame(321.0, (float) $pi->qty_actual);
        $this->assertSame($this->ppicUser->id, $pi->operator_id);
    }

    public function test_tandai_ditimbang_requires_qty(): void
    {
        $item = ProductionItem::find(3);
        $this->assertNotNull($item);

        $stockId = PenimbanganItem::where('production_item_id', $item->id)
            ->orderBy('id')
            ->value('stock_id');

        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.produksi.penimbangan.tandai', $item->id), [
                'stock_id'   => $stockId,
                'qty_actual' => 0,
                'is_weighed' => 1,
            ], ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertStatus(422);
    }

    public function test_tandai_belum_ditimbang_clears_status_and_qty(): void
    {
        $item = ProductionItem::find(3);
        $this->assertNotNull($item);

        $stockId = PenimbanganItem::where('production_item_id', $item->id)
            ->orderBy('id')
            ->value('stock_id');

        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.produksi.penimbangan.tandai', $item->id), [
                'stock_id'   => $stockId,
                'qty_actual' => 0,
                'is_weighed' => 0,
            ], ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertOk();
        $response->assertJson(['success' => true, 'status' => 'BelumDitimbang']);

        $pi = PenimbanganItem::where('production_item_id', $item->id)
            ->where('stock_id', $stockId)
            ->first();
        $this->assertNotNull($pi);
        $this->assertSame('BelumDitimbang', $pi->status);
        $this->assertSame(0.0, (float) $pi->qty_actual);
    }

    public function test_mixing_show_gate_blocks_non_release(): void
    {
        $item = ProductionItem::find(3);
        $this->assertNotNull($item);
        $item->penimbangan()->update(['status' => 'pending']);

        $response = $this->actingAs($this->ppicUser)
            ->get(route('ppic.mixing.show', $item->id));

        $response->assertStatus(404);
    }

    public function test_penimbangan_index_page_renders(): void
    {
        $response = $this->actingAs($this->ppicUser)
            ->get(route('ppic.penimbangan.index'));

        $response->assertStatus(200);
    }

    public function test_qc_index_page_renders(): void
    {
        $response = $this->actingAs($this->ppicUser)
            ->get(route('ppic.penimbangan.qc.index'));

        $response->assertStatus(200);
    }

    public function test_penimbangan_datatables_ajax_query_runs(): void
    {
        $response = $this->actingAs($this->ppicUser)
            ->get(route('ppic.penimbangan.index'), ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertOk();
        $response->assertJsonStructure(['data']);
    }

    public function test_mixing_datatables_ajax_query_runs(): void
    {
        $response = $this->actingAs($this->ppicUser)
            ->get(route('ppic.mixing.index'), ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertOk();
        $response->assertJsonStructure(['data']);
    }
}
