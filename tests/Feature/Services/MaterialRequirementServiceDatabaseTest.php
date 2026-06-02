<?php

namespace Tests\Feature\Services;

use App\Models\MasterData\Attribute;
use App\Models\MasterData\AttributeGroup;
use App\Models\PurchaseOrder;
use App\Services\MaterialRequirementService;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Database-dependent property tests for MaterialRequirementService.
 *
 * Uses DatabaseTransactions to wrap each test in a transaction that is rolled back,
 * avoiding the need for migrate:fresh (which has migration conflicts in this project).
 *
 * Feature: ppic-material-requirement
 */
class MaterialRequirementServiceDatabaseTest extends TestCase
{
    use DatabaseTransactions, TestTrait;

    private MaterialRequirementService $service;
    private ?int $finishGoodCategoryId = null;
    private ?int $otherCategoryId = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MaterialRequirementService();
        $this->setupCategories();
    }

    /**
     * Set up or find the attribute categories needed for tests.
     * Creates them if they don't exist.
     */
    private function setupCategories(): void
    {
        // Find or create the SLS_CATEGORY attribute group
        $group = AttributeGroup::firstOrCreate(
            ['code' => 'SLS_CATEGORY'],
            ['name' => 'Sales Category', 'description' => 'PO Sales Categories']
        );

        // Find or create the 'Finish Good' attribute
        $finishGoodAttr = Attribute::firstOrCreate(
            ['code' => 'FINISH_GOOD', 'group_id' => $group->id],
            ['name' => 'Finish Good', 'is_active' => true]
        );
        $this->finishGoodCategoryId = $finishGoodAttr->id;

        // Find or create a non-Finish Good attribute
        $otherAttr = Attribute::firstOrCreate(
            ['code' => 'RAW_MATERIAL', 'group_id' => $group->id],
            ['name' => 'Raw Material', 'is_active' => true]
        );
        $this->otherCategoryId = $otherAttr->id;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Property 1: Filter PO Finish Good
    // Feature: ppic-material-requirement, Property 1: Filter PO Finish Good
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @test
     * **Validates: Requirements 1.1**
     *
     * For any collection of POs with various categories,
     * getFinishGoodPos() only returns POs with po_category = 'Finish Good'.
     * No PO with any other category should appear in the results.
     */
    public function property_1_filter_po_finish_good_only_returns_finish_good_pos()
    {
        $this
            ->forAll(
                Generator\choose(1, 3)  // number of non-Finish Good POs to create
            )
            ->then(function ($numOtherPos) {
                $createdIds = [];

                // Create POs with non-Finish Good category
                for ($i = 0; $i < $numOtherPos; $i++) {
                    $po = PurchaseOrder::create([
                        'po_number'   => 'PO-TEST-NFG-' . uniqid(),
                        'po_category' => $this->otherCategoryId,
                        'po_date'     => now()->toDateString(),
                        'type'        => 'out',
                        'created_by'  => 1,
                    ]);
                    $createdIds[] = $po->id;
                }

                // Create a PO with Finish Good category
                $finishGoodPo = PurchaseOrder::create([
                    'po_number'   => 'PO-TEST-FG-' . uniqid(),
                    'po_category' => $this->finishGoodCategoryId,
                    'po_date'     => now()->toDateString(),
                    'type'        => 'out',
                    'created_by'  => 1,
                ]);
                $createdIds[] = $finishGoodPo->id;

                $request = new Request();
                $result  = $this->service->getFinishGoodPos($request);

                // All returned POs must have po_category pointing to 'Finish Good' attribute
                foreach ($result as $po) {
                    $this->assertEquals(
                        $this->finishGoodCategoryId,
                        $po->po_category,
                        "Found PO with category ID '{$po->po_category}' but expected only Finish Good ID '{$this->finishGoodCategoryId}'. "
                        . "PO number: {$po->po_number}"
                    );
                }

                // The non-Finish Good POs must NOT appear in results
                $returnedIds = $result->pluck('id')->toArray();
                for ($i = 0; $i < $numOtherPos; $i++) {
                    $this->assertNotContains(
                        $createdIds[$i],
                        $returnedIds,
                        "PO with non-Finish Good category should not appear in Finish Good results"
                    );
                }

                // The Finish Good PO MUST appear in results
                $this->assertContains(
                    $finishGoodPo->id,
                    $returnedIds,
                    "Finish Good PO should appear in results"
                );

                // Clean up for next iteration
                PurchaseOrder::whereIn('id', $createdIds)->delete();
            });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Property 2: Filter Pencarian PO Konsisten
    // Feature: ppic-material-requirement, Property 2: Filter pencarian PO konsisten
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @test
     * **Validates: Requirements 1.4**
     *
     * All returned POs satisfy all given filter criteria (date range filter).
     */
    public function property_2_filter_pencarian_po_consistent_date_range()
    {
        $this
            ->forAll(
                Generator\choose(1, 30),  // days offset from today
                Generator\choose(1, 10)   // range size in days
            )
            ->then(function ($daysOffset, $rangeSize) {
                $dateFrom = now()->subDays($daysOffset + $rangeSize)->toDateString();
                $dateTo   = now()->subDays($daysOffset)->toDateString();

                // Create a PO within the date range
                $poInRange = PurchaseOrder::create([
                    'po_number'   => 'PO-INRANGE-' . uniqid(),
                    'po_category' => $this->finishGoodCategoryId,
                    'po_date'     => $dateFrom,
                    'type'        => 'out',
                    'created_by'  => 1,
                ]);

                // Create a PO outside the date range (in the future)
                $poOutOfRange = PurchaseOrder::create([
                    'po_number'   => 'PO-OUTRANGE-' . uniqid(),
                    'po_category' => $this->finishGoodCategoryId,
                    'po_date'     => now()->addDays(100)->toDateString(),
                    'type'        => 'out',
                    'created_by'  => 1,
                ]);

                // Filter by date range
                $request = new Request([
                    'date_from' => $dateFrom,
                    'date_to'   => $dateTo,
                ]);
                $result = $this->service->getFinishGoodPos($request);

                // All returned POs must satisfy the date filter
                foreach ($result as $po) {
                    $poDate = $po->po_date->format('Y-m-d');
                    $this->assertGreaterThanOrEqual(
                        $dateFrom,
                        $poDate,
                        "PO date {$poDate} is before date_from {$dateFrom}"
                    );
                    $this->assertLessThanOrEqual(
                        $dateTo,
                        $poDate,
                        "PO date {$poDate} is after date_to {$dateTo}"
                    );
                }

                // The out-of-range PO must NOT appear in results
                $returnedIds = $result->pluck('id')->toArray();
                $this->assertNotContains(
                    $poOutOfRange->id,
                    $returnedIds,
                    "PO outside date range should not appear in filtered results"
                );

                // Clean up for next iteration
                $poInRange->delete();
                $poOutOfRange->delete();
            });
    }

    /**
     * @test
     * **Validates: Requirements 1.4**
     *
     * Filter by po_number: all returned POs must contain the search term in their po_number.
     */
    public function property_2b_filter_by_po_number_consistent()
    {
        $this
            ->forAll(
                Generator\elements(['ALPHA', 'BETA', 'GAMMA', 'DELTA', 'EPSILON'])
            )
            ->then(function ($searchTerm) {
                // Create a PO with the search term in its number
                $matchingPo = PurchaseOrder::create([
                    'po_number'   => 'PO-' . $searchTerm . '-' . uniqid(),
                    'po_category' => $this->finishGoodCategoryId,
                    'po_date'     => now()->toDateString(),
                    'type'        => 'out',
                    'created_by'  => 1,
                ]);

                // Create a PO without the search term
                $nonMatchingPo = PurchaseOrder::create([
                    'po_number'   => 'PO-NOMATCH-' . uniqid(),
                    'po_category' => $this->finishGoodCategoryId,
                    'po_date'     => now()->toDateString(),
                    'type'        => 'out',
                    'created_by'  => 1,
                ]);

                $request = new Request(['po_number' => $searchTerm]);
                $result  = $this->service->getFinishGoodPos($request);

                // All returned POs must contain the search term in their po_number
                foreach ($result as $po) {
                    $this->assertStringContainsStringIgnoringCase(
                        $searchTerm,
                        $po->po_number,
                        "PO number '{$po->po_number}' does not contain filter '{$searchTerm}'"
                    );
                }

                // The non-matching PO must NOT appear in results
                $returnedIds = $result->pluck('id')->toArray();
                $this->assertNotContains(
                    $nonMatchingPo->id,
                    $returnedIds,
                    "Non-matching PO should not appear in filtered results"
                );

                // The matching PO MUST appear in results
                $this->assertContains(
                    $matchingPo->id,
                    $returnedIds,
                    "Matching PO should appear in filtered results"
                );

                // Clean up for next iteration
                $matchingPo->delete();
                $nonMatchingPo->delete();
            });
    }
}
