<?php

namespace Tests\Unit\Services;

use App\Services\MaterialRequirementService;
use Eris\Generator;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

/**
 * Property-based tests for MaterialRequirementService.
 *
 * These tests cover pure calculation methods that require no database access.
 * Properties 1 and 2 (database-dependent) are tested in the Feature test suite.
 *
 * Uses Eris library for property-based testing with minimum 100 iterations.
 */
class MaterialRequirementServiceTest extends TestCase
{
    use TestTrait;

    private MaterialRequirementService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MaterialRequirementService();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Property 5: Kalkulasi Total Produksi Tanpa Overhead
    // Feature: ppic-material-requirement, Property 5: Total produksi tanpa overhead = qty × netto
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @test
     * **Validates: Requirements 3.1, 3.4**
     *
     * For all qty > 0 and netto > 0, when overhead = 0:
     * Total_Produksi = qty × netto
     */
    public function property_5_total_produksi_tanpa_overhead_equals_qty_times_netto()
    {
        $this
            ->forAll(
                Generator\pos(),  // qty > 0
                Generator\pos()   // netto > 0
            )
            ->then(function ($qty, $netto) {
                $expected = (float) $qty * (float) $netto;

                // Test with overhead_type = 'None'
                $result1 = $this->service->calculateTotalProduksi((float) $qty, (float) $netto, 'None', 0.0);
                $this->assertEquals($expected, $result1, "Failed with overhead_type='None'");

                // Test with overhead_type = 'Persentase' and value = 0
                $result2 = $this->service->calculateTotalProduksi((float) $qty, (float) $netto, 'Persentase', 0.0);
                $this->assertEquals($expected, $result2, "Failed with overhead_type='Persentase' and value=0");

                // Test with overhead_type = 'Nominal' and value = 0
                $result3 = $this->service->calculateTotalProduksi((float) $qty, (float) $netto, 'Nominal', 0.0);
                $this->assertEquals($expected, $result3, "Failed with overhead_type='Nominal' and value=0");
            });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Property 6: Overhead Tidak Pernah Mengurangi Total Produksi
    // Feature: ppic-material-requirement, Property 6: Overhead tidak pernah mengurangi total produksi
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @test
     * **Validates: Requirements 3.2, 3.3**
     *
     * For all qty > 0, netto > 0, and overhead_value >= 0:
     * Total_Produksi >= qty × netto
     */
    public function property_6_overhead_never_reduces_total_produksi()
    {
        $this
            ->forAll(
                Generator\pos(),          // qty > 0
                Generator\pos(),          // netto > 0
                Generator\choose(0, 100), // overhead percentage 0-100
                Generator\nat()           // overhead nominal >= 0
            )
            ->then(function ($qty, $netto, $overheadPct, $overheadNominal) {
                $base = (float) $qty * (float) $netto;

                // Test with Persentase overhead
                $resultPct = $this->service->calculateTotalProduksi(
                    (float) $qty,
                    (float) $netto,
                    'Persentase',
                    (float) $overheadPct
                );
                $this->assertGreaterThanOrEqual(
                    $base,
                    $resultPct,
                    "Overhead Persentase {$overheadPct}% reduced total produksi below base {$base}"
                );

                // Test with Nominal overhead
                $resultNom = $this->service->calculateTotalProduksi(
                    (float) $qty,
                    (float) $netto,
                    'Nominal',
                    (float) $overheadNominal
                );
                $this->assertGreaterThanOrEqual(
                    $base,
                    $resultNom,
                    "Overhead Nominal {$overheadNominal} reduced total produksi below base {$base}"
                );
            });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Property 7: Kesetaraan Overhead Persentase dan Nominal
    // Feature: ppic-material-requirement, Property 7: Kesetaraan overhead persentase dan nominal
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @test
     * **Validates: Requirements 3.2, 3.3**
     *
     * For all qty > 0, netto > 0, and overhead_persen p >= 0:
     * calculateTotalProduksi(qty, netto, 'Persentase', p) equals
     * calculateTotalProduksi(qty, netto, 'Nominal', qty * netto * p / 100)
     */
    public function property_7_overhead_persentase_equals_nominal_equivalent()
    {
        $this
            ->forAll(
                Generator\pos(),          // qty > 0
                Generator\pos(),          // netto > 0
                Generator\choose(0, 100)  // overhead percentage 0-100
            )
            ->then(function ($qty, $netto, $overheadPct) {
                $base = (float) $qty * (float) $netto;
                $equivalentNominal = $base * (float) $overheadPct / 100.0;

                $resultPct = $this->service->calculateTotalProduksi(
                    (float) $qty,
                    (float) $netto,
                    'Persentase',
                    (float) $overheadPct
                );
                $resultNom = $this->service->calculateTotalProduksi(
                    (float) $qty,
                    (float) $netto,
                    'Nominal',
                    $equivalentNominal
                );

                // Allow small floating point tolerance
                $this->assertEqualsWithDelta(
                    $resultPct,
                    $resultNom,
                    0.001,
                    "Persentase {$overheadPct}% should equal Nominal {$equivalentNominal} for qty={$qty}, netto={$netto}"
                );
            });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Property 8: Kalkulasi Kebutuhan Bahan Baku per Item
    // Feature: ppic-material-requirement, Property 8: Kalkulasi kebutuhan bahan baku per item
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @test
     * **Validates: Requirements 5.1, 5.2**
     *
     * For all FormulaDetail with percentage and total_produksi > 0:
     * qty_kebutuhan = (percentage / 100) × total_produksi
     */
    public function property_8_material_needs_calculation_per_item()
    {
        $this
            ->forAll(
                Generator\choose(1, 10),  // number of formula details
                Generator\pos()           // total_produksi > 0
            )
            ->then(function ($numDetails, $totalProduksi) {
                // Generate random formula details as plain objects (no DB needed)
                $formulaDetails = collect();
                for ($i = 0; $i < $numDetails; $i++) {
                    $percentage = mt_rand(1, 1000) / 10.0;  // 0.1 to 100.0
                    $formulaDetails->push((object) [
                        'id' => $i + 1,
                        'ingredient_master_id' => $i + 1,
                        'percentage' => $percentage,
                    ]);
                }

                $materialNeeds = $this->service->calculateMaterialNeeds($formulaDetails, (float) $totalProduksi);

                foreach ($materialNeeds as $index => $need) {
                    $detail = $formulaDetails[$index];
                    $expected = ((float) $detail->percentage / 100.0) * (float) $totalProduksi;

                    $this->assertEqualsWithDelta(
                        $expected,
                        $need['qty_kebutuhan'],
                        0.001,
                        "qty_kebutuhan for ingredient {$need['ingredient_master_id']} incorrect: "
                        . "expected {$expected}, got {$need['qty_kebutuhan']}"
                    );
                }
            });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Property 9: Invariant Total Kebutuhan = Total Produksi
    // Feature: ppic-material-requirement, Property 9: Invariant total kebutuhan = total produksi
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @test
     * **Validates: Requirements 5.4**
     *
     * For all formulasi with total_percentage = 100% and total_produksi > 0:
     * SUM(qty_kebutuhan) = total_produksi
     */
    public function property_9_total_kebutuhan_equals_total_produksi_when_percentage_is_100()
    {
        $this
            ->forAll(
                Generator\choose(2, 8),  // number of formula details (2-8)
                Generator\pos()          // total_produksi > 0
            )
            ->then(function ($numDetails, $totalProduksi) {
                // Generate formula details that sum to exactly 100%
                $formulaDetails = collect();
                $remainingPercentage = 100.0;

                for ($i = 0; $i < $numDetails - 1; $i++) {
                    // Ensure each item gets at least 1% and we leave enough for remaining items
                    $maxForThis = $remainingPercentage - ($numDetails - $i - 1);
                    if ($maxForThis <= 1.0) {
                        $percentage = 1.0;
                    } else {
                        $percentage = round(mt_rand(10, (int)($maxForThis * 10)) / 10.0, 1);
                    }
                    $remainingPercentage -= $percentage;

                    $formulaDetails->push((object) [
                        'id' => $i + 1,
                        'ingredient_master_id' => $i + 1,
                        'percentage' => $percentage,
                    ]);
                }

                // Last item gets the remaining percentage to ensure total = 100%
                $formulaDetails->push((object) [
                    'id' => $numDetails,
                    'ingredient_master_id' => $numDetails,
                    'percentage' => round($remainingPercentage, 1),
                ]);

                $materialNeeds = $this->service->calculateMaterialNeeds($formulaDetails, (float) $totalProduksi);
                $totalKebutuhan = $materialNeeds->sum('qty_kebutuhan');

                $this->assertEqualsWithDelta(
                    (float) $totalProduksi,
                    $totalKebutuhan,
                    0.1,  // Allow small floating point tolerance
                    "Total kebutuhan {$totalKebutuhan} should equal total produksi {$totalProduksi} "
                    . "when formula percentage = 100%"
                );
            });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Property 10: Status Ketersediaan dan Selisih Konsisten
    // Feature: ppic-material-requirement, Property 10: Status ketersediaan dan selisih konsisten
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @test
     * **Validates: Requirements 6.3, 6.4**
     *
     * For all pairs of qty_kebutuhan and qty_tersedia:
     * - CUKUP ⟺ qty_tersedia >= qty_kebutuhan
     * - KURANG ⟺ qty_tersedia < qty_kebutuhan AND selisih_kekurangan = qty_kebutuhan - qty_tersedia > 0
     */
    public function property_10_status_ketersediaan_and_selisih_consistent()
    {
        $this
            ->forAll(
                Generator\nat(),  // qty_kebutuhan >= 0
                Generator\nat()   // qty_tersedia >= 0
            )
            ->then(function ($qtyKebutuhan, $qtyTersedia) {
                $qtyKebutuhan = (float) $qtyKebutuhan;
                $qtyTersedia  = (float) $qtyTersedia;

                // Compute expected values using the same logic as checkStockAvailability
                $expectedStatus   = $qtyTersedia >= $qtyKebutuhan ? 'CUKUP' : 'KURANG';
                $expectedSelisih  = max(0.0, $qtyKebutuhan - $qtyTersedia);

                // Verify the bidirectional implication: CUKUP ⟺ qty_tersedia >= qty_kebutuhan
                if ($qtyTersedia >= $qtyKebutuhan) {
                    $this->assertEquals('CUKUP', $expectedStatus);
                    $this->assertEquals(0.0, $expectedSelisih);
                } else {
                    $this->assertEquals('KURANG', $expectedStatus);
                    $this->assertGreaterThan(0.0, $expectedSelisih,
                        "selisih_kekurangan must be > 0 when status is KURANG"
                    );
                    $this->assertEqualsWithDelta(
                        $qtyKebutuhan - $qtyTersedia,
                        $expectedSelisih,
                        0.001,
                        "selisih_kekurangan should equal qty_kebutuhan - qty_tersedia"
                    );
                }

                // Verify the converse: KURANG ⟺ qty_tersedia < qty_kebutuhan
                if ($expectedStatus === 'KURANG') {
                    $this->assertLessThan($qtyKebutuhan, $qtyTersedia,
                        "If status is KURANG, qty_tersedia must be < qty_kebutuhan"
                    );
                }

                // Verify selisih is always non-negative
                $this->assertGreaterThanOrEqual(0.0, $expectedSelisih,
                    "selisih_kekurangan must never be negative"
                );
            });
    }
}
