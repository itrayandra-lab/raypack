<?php

namespace Tests\Feature;

use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockReserve;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockConsistencyTest extends TestCase
{
    /**
     * Test: Validasi konsistensi qty_total dengan sum StockMovement
     * qty_total harus sama dengan sum dari semua qty_change di StockMovement
     */
    public function test_qty_total_matches_stock_movements(): void
    {
        $stocks = Stock::with('movements')->get();
        $inconsistencies = [];

        foreach ($stocks as $stock) {
            $sumMovements = $stock->movements->sum('qty_change');
            
            // Toleransi 0.001 untuk floating point precision
            if (abs($stock->qty_total - $sumMovements) > 0.001) {
                $inconsistencies[] = [
                    'stock_id' => $stock->id,
                    'batch_number' => $stock->batch_number,
                    'qty_total' => $stock->qty_total,
                    'sum_movements' => $sumMovements,
                    'difference' => $stock->qty_total - $sumMovements,
                ];
            }
        }

        if (!empty($inconsistencies)) {
            $this->fail(
                "Found " . count($inconsistencies) . " stock(s) with inconsistent qty_total:\n" .
                json_encode($inconsistencies, JSON_PRETTY_PRINT)
            );
        }

        $this->assertTrue(true, "All stocks have consistent qty_total with movements");
    }

    /**
     * Test: Validasi konsistensi qty_available + qty_reserved = qty_total
     * Untuk stok dengan status Release
     */
    public function test_qty_available_plus_reserved_equals_total_for_released_stock(): void
    {
        $stocks = Stock::where('status_qc', 'Release')->get();
        $inconsistencies = [];

        foreach ($stocks as $stock) {
            $calculated = $stock->qty_available + $stock->qty_reserved;
            
            // Toleransi 0.001 untuk floating point precision
            if (abs($stock->qty_total - $calculated) > 0.001) {
                $inconsistencies[] = [
                    'stock_id' => $stock->id,
                    'batch_number' => $stock->batch_number,
                    'qty_total' => $stock->qty_total,
                    'qty_available' => $stock->qty_available,
                    'qty_reserved' => $stock->qty_reserved,
                    'calculated' => $calculated,
                    'difference' => $stock->qty_total - $calculated,
                ];
            }
        }

        if (!empty($inconsistencies)) {
            $this->fail(
                "Found " . count($inconsistencies) . " released stock(s) with inconsistent qty breakdown:\n" .
                json_encode($inconsistencies, JSON_PRETTY_PRINT)
            );
        }

        $this->assertTrue(true, "All released stocks have consistent qty breakdown");
    }

    /**
     * Test: Validasi konsistensi qty_reserved dengan sum StockReserve
     * qty_reserved harus sama dengan sum dari semua StockReserve yang Pending
     */
    public function test_qty_reserved_matches_pending_reserves(): void
    {
        $stocks = Stock::with(['reserves' => function ($q) {
            $q->where('status', 'Pending');
        }])->get();
        
        $inconsistencies = [];

        foreach ($stocks as $stock) {
            $sumReserves = $stock->reserves->sum('qty_number');
            
            // Toleransi 0.001 untuk floating point precision
            if (abs($stock->qty_reserved - $sumReserves) > 0.001) {
                $inconsistencies[] = [
                    'stock_id' => $stock->id,
                    'batch_number' => $stock->batch_number,
                    'qty_reserved' => $stock->qty_reserved,
                    'sum_pending_reserves' => $sumReserves,
                    'difference' => $stock->qty_reserved - $sumReserves,
                    'pending_reserves_count' => $stock->reserves->count(),
                ];
            }
        }

        if (!empty($inconsistencies)) {
            $this->fail(
                "Found " . count($inconsistencies) . " stock(s) with inconsistent qty_reserved:\n" .
                json_encode($inconsistencies, JSON_PRETTY_PRINT)
            );
        }

        $this->assertTrue(true, "All stocks have consistent qty_reserved with pending reserves");
    }

    /**
     * Test: Validasi konsistensi konversi tracking di StockMovement
     * converted_qty harus sama dengan abs(qty_change)
     */
    public function test_stock_movement_conversion_consistency(): void
    {
        $movements = StockMovement::whereNotNull('converted_qty')->get();
        $inconsistencies = [];

        foreach ($movements as $movement) {
            $expectedConverted = abs($movement->qty_change);
            
            // Toleransi 0.001 untuk floating point precision
            if (abs($movement->converted_qty - $expectedConverted) > 0.001) {
                $inconsistencies[] = [
                    'movement_id' => $movement->id,
                    'batch_number' => $movement->batch_number,
                    'movement_type' => $movement->movement_type,
                    'qty_change' => $movement->qty_change,
                    'converted_qty' => $movement->converted_qty,
                    'expected' => $expectedConverted,
                    'difference' => $movement->converted_qty - $expectedConverted,
                ];
            }
        }

        if (!empty($inconsistencies)) {
            $this->fail(
                "Found " . count($inconsistencies) . " movement(s) with inconsistent conversion:\n" .
                json_encode($inconsistencies, JSON_PRETTY_PRINT)
            );
        }

        $this->assertTrue(true, "All stock movements have consistent conversion tracking");
    }

    /**
     * Test: Validasi tidak ada qty negatif yang tidak valid
     * qty_total, qty_available, qty_reserved tidak boleh negatif
     */
    public function test_no_invalid_negative_quantities(): void
    {
        $invalidStocks = Stock::where(function ($q) {
            $q->where('qty_total', '<', 0)
              ->orWhere('qty_available', '<', 0)
              ->orWhere('qty_reserved', '<', 0);
        })->get();

        $issues = [];
        foreach ($invalidStocks as $stock) {
            $issues[] = [
                'stock_id' => $stock->id,
                'batch_number' => $stock->batch_number,
                'qty_total' => $stock->qty_total,
                'qty_available' => $stock->qty_available,
                'qty_reserved' => $stock->qty_reserved,
            ];
        }

        if (!empty($issues)) {
            $this->fail(
                "Found " . count($issues) . " stock(s) with invalid negative quantities:\n" .
                json_encode($issues, JSON_PRETTY_PRINT)
            );
        }

        $this->assertTrue(true, "No stocks have invalid negative quantities");
    }

    /**
     * Test: Validasi status QC konsisten dengan qty_available
     * - Status 'Check QC' atau 'Karantina': qty_available harus 0
     * - Status 'Tolak': qty_available dan qty_reserved harus 0
     */
    public function test_qc_status_consistency(): void
    {
        $inconsistencies = [];

        // Check QC dan Karantina harus qty_available = 0
        $checkQcStocks = Stock::whereIn('status_qc', ['Check QC', 'Karantina'])
            ->where('qty_available', '>', 0)
            ->get();

        foreach ($checkQcStocks as $stock) {
            $inconsistencies[] = [
                'stock_id' => $stock->id,
                'batch_number' => $stock->batch_number,
                'status_qc' => $stock->status_qc,
                'issue' => 'qty_available should be 0 for Check QC/Karantina status',
                'qty_available' => $stock->qty_available,
            ];
        }

        // Tolak harus qty_available = 0 dan qty_reserved = 0
        $rejectedStocks = Stock::where('status_qc', 'Tolak')
            ->where(function ($q) {
                $q->where('qty_available', '>', 0)
                  ->orWhere('qty_reserved', '>', 0);
            })
            ->get();

        foreach ($rejectedStocks as $stock) {
            $inconsistencies[] = [
                'stock_id' => $stock->id,
                'batch_number' => $stock->batch_number,
                'status_qc' => $stock->status_qc,
                'issue' => 'qty_available and qty_reserved should be 0 for Tolak status',
                'qty_available' => $stock->qty_available,
                'qty_reserved' => $stock->qty_reserved,
            ];
        }

        if (!empty($inconsistencies)) {
            $this->fail(
                "Found " . count($inconsistencies) . " stock(s) with inconsistent QC status:\n" .
                json_encode($inconsistencies, JSON_PRETTY_PRINT)
            );
        }

        $this->assertTrue(true, "All stocks have consistent QC status");
    }

    /**
     * Test: Generate summary report
     * Menampilkan ringkasan kondisi stok saat ini
     */
    public function test_generate_stock_summary_report(): void
    {
        $totalStocks = Stock::count();
        $totalQtyTotal = Stock::sum('qty_total');
        $totalQtyAvailable = Stock::sum('qty_available');
        $totalQtyReserved = Stock::sum('qty_reserved');
        
        $byStatus = Stock::selectRaw('status_qc, count(*) as count, sum(qty_total) as total_qty')
            ->groupBy('status_qc')
            ->get()
            ->keyBy('status_qc');

        $byWarehouse = Stock::selectRaw('warehouses_category, count(*) as count, sum(qty_total) as total_qty')
            ->groupBy('warehouses_category')
            ->get()
            ->keyBy('warehouses_category');

        $totalMovements = StockMovement::count();
        $totalReserves = StockReserve::where('status', 'Pending')->count();

        $report = [
            'summary' => [
                'total_stocks' => $totalStocks,
                'total_qty_total' => round($totalQtyTotal, 3),
                'total_qty_available' => round($totalQtyAvailable, 3),
                'total_qty_reserved' => round($totalQtyReserved, 3),
                'total_movements' => $totalMovements,
                'total_pending_reserves' => $totalReserves,
            ],
            'by_status' => $byStatus->map(fn($s) => [
                'count' => $s->count,
                'total_qty' => round($s->total_qty, 3),
            ]),
            'by_warehouse' => $byWarehouse->map(fn($w) => [
                'count' => $w->count,
                'total_qty' => round($w->total_qty, 3),
            ]),
        ];

        echo "\n\n=== STOCK SUMMARY REPORT ===\n";
        echo json_encode($report, JSON_PRETTY_PRINT) . "\n";
        echo "============================\n\n";

        $this->assertTrue(true, "Stock summary report generated");
    }
}
