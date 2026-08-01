<?php

namespace Tests\Feature\Http\Controllers\Admin\Ppic;

use App\Models\PpicMaterialCheck;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PpicMaterialCheckControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected User $ppicUser;
    protected User $adminUser;
    protected User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ppicUser = $this->createPpicTestUser();

        $adminRole = Role::create(['name' => 'Test-Admin-' . Str::random(8)]);
        $adminRole->givePermissionTo(['ppic.material-check.view', 'ppic.packaging-check.view-all']);

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole($adminRole);

        $this->otherUser = User::factory()->create();
        // Don't assign any PPIC or Admin role
    }

    /**
     * Create a PPIC user with a dedicated test role so tests do not depend on
     * the database's role-permission config (notably: no view-all permission).
     */
    private function createPpicTestUser(): User
    {
        $role = Role::create(['name' => 'Test-PPIC-' . Str::random(8)]);
        $role->givePermissionTo(['ppic.material-check.view', 'ppic.material-check.create']);

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    /**
     * Reuse an existing PO item that has a released formula (required by store()).
     */
    private function releasedPoItem(): PurchaseOrderItem
    {
        $poItem = PurchaseOrderItem::whereNotNull('formula_id')
            ->whereNotNull('netto')
            ->whereHas('formula', function ($q) {
                $q->where('status', 'release');
            })
            ->first();

        if (!$poItem) {
            $this->fail('Tidak ada PO item dengan formula release di database untuk menjalankan test.');
        }

        return $poItem;
    }

    /**
     * Insert a material check record directly (avoids the broken factory chain).
     */
    private function createCheck(User $creator): PpicMaterialCheck
    {
        $poItem = $this->releasedPoItem();

        return PpicMaterialCheck::create([
            'po_id'           => $poItem->purchase_orders_id,
            'po_item_id'      => $poItem->id,
            'formula_id'      => $poItem->formula_id,
            'qty_produksi'    => 10,
            'netto_produk'    => 5,
            'overhead_type'   => 'None',
            'overhead_value'  => 0,
            'total_produksi'  => 50,
            'created_by'      => $creator->id,
        ]);
    }

    // ─── 5.8: Unit tests for access and authorization ────────────────────────

    /**
     * Test: Access without login → redirect to login
     * Requirement: 11.1
     */
    public function test_index_without_login_redirects_to_login()
    {
        $response = $this->get(route('ppic.material-check.index'));
        $response->assertRedirect(route('login'));
    }

    /**
     * Test: Access with non-PPIC/Admin role → 403
     * Requirement: 11.1, 11.5
     */
    public function test_index_with_non_ppic_role_returns_403()
    {
        $response = $this->actingAs($this->otherUser)
            ->get(route('ppic.material-check.index'));
        $response->assertStatus(403);
    }

    /**
     * Test: PPIC user can access index
     * Requirement: 11.1
     */
    public function test_index_with_ppic_role_succeeds()
    {
        $response = $this->actingAs($this->ppicUser)
            ->get(route('ppic.material-check.index'));
        $response->assertStatus(200);
    }

    /**
     * Test: Admin user can access index
     * Requirement: 11.1
     */
    public function test_index_with_admin_role_succeeds()
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('ppic.material-check.index'));
        $response->assertStatus(200);
    }

    /**
     * Property 12: Every request from non-PPIC/Admin user returns 403
     * Validates: Requirements 11.1, 11.5
     *
     * This property test verifies that for ANY endpoint in the controller,
     * a non-PPIC/Admin user always receives a 403 response.
     */
    public function test_property_12_non_ppic_admin_always_forbidden()
    {
        // Test multiple endpoints
        $endpoints = [
            'ppic.material-check.index',
            'ppic.material-check.history',
        ];

        foreach ($endpoints as $route) {
            $response = $this->actingAs($this->otherUser)
                ->get(route($route));
            $this->assertEquals(403, $response->getStatusCode(),
                "Route {$route} should return 403 for non-PPIC/Admin user");
        }
    }

    // ─── 5.9: Unit tests for store input validation ────────────────────────

    /**
     * Test: store with qty_produksi = 0 → validation error
     * Requirement: 2.3, 2.4
     */
    public function test_store_with_zero_qty_produksi_fails()
    {
        $poItem = $this->releasedPoItem();

        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.material-check.store'), [
                'po_item_id'    => $poItem->id,
                'qty_produksi'  => 0,
                'overhead_type' => 'None',
                'overhead_value' => 0,
            ]);

        $response->assertSessionHasErrors('qty_produksi');
    }

    /**
     * Test: store with negative qty_produksi → validation error
     * Requirement: 2.3, 2.4
     */
    public function test_store_with_negative_qty_produksi_fails()
    {
        $poItem = $this->releasedPoItem();

        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.material-check.store'), [
                'po_item_id'    => $poItem->id,
                'qty_produksi'  => -5,
                'overhead_type' => 'None',
                'overhead_value' => 0,
            ]);

        $response->assertSessionHasErrors('qty_produksi');
    }

    /**
     * Test: store with overhead_type = Persentase and value > 100 → rejected with error
     * Requirement: 2.6, 2.8
     */
    public function test_store_with_overhead_persentase_over_100_fails()
    {
        $poItem = $this->releasedPoItem();

        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.material-check.store'), [
                'po_item_id'    => $poItem->id,
                'qty_produksi'  => 10,
                'overhead_type' => 'Persentase',
                'overhead_value' => 150,
            ]);

        $response->assertSessionHas('error');
    }

    /**
     * Test: store with overhead_type = Persentase and value < 0 → validation error
     * Requirement: 2.6, 2.8
     */
    public function test_store_with_overhead_persentase_negative_fails()
    {
        $poItem = $this->releasedPoItem();

        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.material-check.store'), [
                'po_item_id'    => $poItem->id,
                'qty_produksi'  => 10,
                'overhead_type' => 'Persentase',
                'overhead_value' => -10,
            ]);

        $response->assertSessionHasErrors('overhead_value');
    }

    /**
     * Test: store with overhead_type = Nominal and negative value → validation error
     * Requirement: 2.7, 2.9
     */
    public function test_store_with_overhead_nominal_negative_fails()
    {
        $poItem = $this->releasedPoItem();

        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.material-check.store'), [
                'po_item_id'    => $poItem->id,
                'qty_produksi'  => 10,
                'overhead_type' => 'Nominal',
                'overhead_value' => -50,
            ]);

        $response->assertSessionHasErrors('overhead_value');
    }

    /**
     * Property 3: All qty_produksi <= 0 always rejected
     * Validates: Requirements 2.3, 2.4, 2.6, 2.8
     *
     * This property test verifies that for ANY value of qty_produksi <= 0,
     * the store endpoint always rejects the input with a validation error.
     */
    public function test_property_3_non_positive_qty_always_rejected()
    {
        $testValues = [0, -0.001, -1, -100, -999.999];

        foreach ($testValues as $qty) {
            $poItem = $this->releasedPoItem();

            $response = $this->actingAs($this->ppicUser)
                ->post(route('ppic.material-check.store'), [
                    'po_item_id'    => $poItem->id,
                    'qty_produksi'  => $qty,
                    'overhead_type' => 'None',
                    'overhead_value' => 0,
                ]);

            $response->assertSessionHasErrors('qty_produksi');
        }
    }

    /**
     * Property 4: Overhead persentase outside [0, 100] always rejected
     * Validates: Requirements 2.6, 2.8
     *
     * This property test verifies that for ANY overhead persentase value
     * outside the range [0, 100], the store endpoint always rejects it.
     */
    public function test_property_4_overhead_persentase_outside_range_rejected()
    {
        // Negative overhead → rejected by validation (min:0)
        $negativeValues = [-1, -50];

        foreach ($negativeValues as $overhead) {
            $poItem = $this->releasedPoItem();

            $response = $this->actingAs($this->ppicUser)
                ->post(route('ppic.material-check.store'), [
                    'po_item_id'    => $poItem->id,
                    'qty_produksi'  => 10,
                    'overhead_type' => 'Persentase',
                    'overhead_value' => $overhead,
                ]);

            $response->assertSessionHasErrors('overhead_value');
        }

        // Overhead > 100 → rejected by controller with error flash
        $overRangeValues = [100.001, 101, 150, 999];

        foreach ($overRangeValues as $overhead) {
            $poItem = $this->releasedPoItem();

            $response = $this->actingAs($this->ppicUser)
                ->post(route('ppic.material-check.store'), [
                    'po_item_id'    => $poItem->id,
                    'qty_produksi'  => 10,
                    'overhead_type' => 'Persentase',
                    'overhead_value' => $overhead,
                ]);

            $response->assertSessionHas('error');
        }

        // Valid values [0, 100] are accepted (no validation error)
        $validValues = [0, 50, 100];

        foreach ($validValues as $overhead) {
            $poItem = $this->releasedPoItem();

            $response = $this->actingAs($this->ppicUser)
                ->post(route('ppic.material-check.store'), [
                    'po_item_id'    => $poItem->id,
                    'qty_produksi'  => 10,
                    'overhead_type' => 'Persentase',
                    'overhead_value' => $overhead,
                ]);

            $response->assertSessionHasNoErrors();
        }
    }

    // ─── 5.10: Unit tests for history data isolation ────────────────────────

    private function ajaxHistoryResponse()
    {
        return $this->get(
            route('ppic.material-check.history', ['draw' => 1, 'start' => 0, 'length' => 100]),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
    }

    /**
     * Test: PPIC user sees only their own sessions in history
     * Requirement: 11.4
     */
    public function test_history_ppic_sees_only_own_sessions()
    {
        // Create sessions for different PPIC users
        $check1 = $this->createCheck($this->ppicUser);
        $check2 = $this->createCheck($this->ppicUser);

        $otherPpic = $this->createPpicTestUser();
        $check3 = $this->createCheck($otherPpic);

        $response = $this->actingAs($this->ppicUser)->ajaxHistoryResponse();

        $response->assertStatus(200);
        $this->assertEquals(2, $response->json('recordsTotal'));

        foreach ($response->json('data') ?? [] as $row) {
            $this->assertEquals($this->ppicUser->id, $row['created_by']);
        }
    }

    /**
     * Test: Admin user sees all sessions in history
     * Requirement: 11.4
     */
    public function test_history_admin_sees_all_sessions()
    {
        $check1 = $this->createCheck($this->ppicUser);
        $check2 = $this->createCheck($this->ppicUser);

        $otherPpic = $this->createPpicTestUser();
        $check3 = $this->createCheck($otherPpic);

        $response = $this->actingAs($this->adminUser)->ajaxHistoryResponse();

        $response->assertStatus(200);
        $this->assertGreaterThanOrEqual(3, $response->json('recordsTotal'));

        $ids = collect($response->json('data') ?? [])->pluck('id')->all();
        $this->assertContains($check1->id, $ids);
        $this->assertContains($check2->id, $ids);
        $this->assertContains($check3->id, $ids);
    }

    /**
     * Property 13: History query only returns sessions created by logged-in PPIC user
     * Validates: Requirements 11.4
     *
     * This property test verifies that for ANY PPIC user, the history endpoint
     * only returns sessions where created_by = user_id.
     */
    public function test_property_13_history_isolation_per_ppic_user()
    {
        // Create multiple PPIC users
        $ppicUsers = [];
        for ($i = 0; $i < 3; $i++) {
            $ppicUsers[] = $this->createPpicTestUser();
        }

        // Create sessions for each PPIC user
        $sessionCounts = [];
        foreach ($ppicUsers as $user) {
            $count = rand(1, 5);
            $sessionCounts[$user->id] = $count;

            for ($i = 0; $i < $count; $i++) {
                $this->createCheck($user);
            }
        }

        // Verify each PPIC user sees only their own sessions
        foreach ($ppicUsers as $user) {
            $response = $this->actingAs($user)->ajaxHistoryResponse();

            $response->assertStatus(200);
            $this->assertEquals(
                $sessionCounts[$user->id],
                $response->json('recordsTotal'),
                "PPIC user {$user->id} should see exactly {$sessionCounts[$user->id]} sessions"
            );

            foreach ($response->json('data') ?? [] as $row) {
                $this->assertEquals($user->id, $row['created_by'],
                    "PPIC user {$user->id} should only see their own sessions");
            }
        }
    }
}
