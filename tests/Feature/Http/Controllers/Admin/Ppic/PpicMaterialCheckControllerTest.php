<?php

namespace Tests\Feature\Http\Controllers\Admin\Ppic;

use App\Models\PpicMaterialCheck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PpicMaterialCheckControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $ppicUser;
    protected User $adminUser;
    protected User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test users with roles
        $this->ppicUser = User::factory()->create();
        $this->ppicUser->assignRole('PPIC');

        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole('Admin');

        $this->otherUser = User::factory()->create();
        // Don't assign any PPIC or Admin role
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
        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.material-check.store'), [
                'po_item_id'    => 999,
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
        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.material-check.store'), [
                'po_item_id'    => 999,
                'qty_produksi'  => -5,
                'overhead_type' => 'None',
                'overhead_value' => 0,
            ]);

        $response->assertSessionHasErrors('qty_produksi');
    }

    /**
     * Test: store with overhead_type = Persentase and value > 100 → validation error
     * Requirement: 2.6, 2.8
     */
    public function test_store_with_overhead_persentase_over_100_fails()
    {
        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.material-check.store'), [
                'po_item_id'    => 999,
                'qty_produksi'  => 10,
                'overhead_type' => 'Persentase',
                'overhead_value' => 150,
            ]);

        $response->assertSessionHasErrors();
        $response->assertSessionHas('error');
    }

    /**
     * Test: store with overhead_type = Persentase and value < 0 → validation error
     * Requirement: 2.6, 2.8
     */
    public function test_store_with_overhead_persentase_negative_fails()
    {
        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.material-check.store'), [
                'po_item_id'    => 999,
                'qty_produksi'  => 10,
                'overhead_type' => 'Persentase',
                'overhead_value' => -10,
            ]);

        $response->assertSessionHasErrors();
    }

    /**
     * Test: store with overhead_type = Nominal and negative value → validation error
     * Requirement: 2.7, 2.9
     */
    public function test_store_with_overhead_nominal_negative_fails()
    {
        $response = $this->actingAs($this->ppicUser)
            ->post(route('ppic.material-check.store'), [
                'po_item_id'    => 999,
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
            $response = $this->actingAs($this->ppicUser)
                ->post(route('ppic.material-check.store'), [
                    'po_item_id'    => 999,
                    'qty_produksi'  => $qty,
                    'overhead_type' => 'None',
                    'overhead_value' => 0,
                ]);

            $this->assertTrue(
                $response->sessionHasErrors('qty_produksi'),
                "qty_produksi = {$qty} should be rejected"
            );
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
        $invalidValues = [-1, -50, 100.001, 101, 150, 999];

        foreach ($invalidValues as $overhead) {
            $response = $this->actingAs($this->ppicUser)
                ->post(route('ppic.material-check.store'), [
                    'po_item_id'    => 999,
                    'qty_produksi'  => 10,
                    'overhead_type' => 'Persentase',
                    'overhead_value' => $overhead,
                ]);

            $this->assertTrue(
                $response->sessionHasErrors() || $response->sessionHas('error'),
                "overhead_value = {$overhead} should be rejected"
            );
        }

        // Also test valid values are accepted (should not error on validation)
        $validValues = [0, 50, 100];

        foreach ($validValues as $overhead) {
            $response = $this->actingAs($this->ppicUser)
                ->post(route('ppic.material-check.store'), [
                    'po_item_id'    => 999,
                    'qty_produksi'  => 10,
                    'overhead_type' => 'Persentase',
                    'overhead_value' => $overhead,
                ]);

            // Should not have overhead_value error
            $this->assertFalse(
                $response->sessionHasErrors('overhead_value'),
                "overhead_value = {$overhead} should not have validation error"
            );
        }
    }

    // ─── 5.10: Unit tests for history data isolation ────────────────────────

    /**
     * Test: PPIC user sees only their own sessions in history
     * Requirement: 11.4
     */
    public function test_history_ppic_sees_only_own_sessions()
    {
        // Create sessions for different PPIC users
        $check1 = PpicMaterialCheck::factory()->create(['created_by' => $this->ppicUser->id]);
        $check2 = PpicMaterialCheck::factory()->create(['created_by' => $this->ppicUser->id]);

        $otherPpic = User::factory()->create();
        $otherPpic->assignRole('PPIC');
        $check3 = PpicMaterialCheck::factory()->create(['created_by' => $otherPpic->id]);

        $response = $this->actingAs($this->ppicUser)
            ->get(route('ppic.material-check.history'));

        $response->assertStatus(200);
        $this->assertCount(2, $response->viewData('checks')->items());
    }

    /**
     * Test: Admin user sees all sessions in history
     * Requirement: 11.4
     */
    public function test_history_admin_sees_all_sessions()
    {
        $check1 = PpicMaterialCheck::factory()->create(['created_by' => $this->ppicUser->id]);
        $check2 = PpicMaterialCheck::factory()->create(['created_by' => $this->ppicUser->id]);

        $otherPpic = User::factory()->create();
        $otherPpic->assignRole('PPIC');
        $check3 = PpicMaterialCheck::factory()->create(['created_by' => $otherPpic->id]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('ppic.material-check.history'));

        $response->assertStatus(200);
        $this->assertCount(3, $response->viewData('checks')->items());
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
            $user = User::factory()->create();
            $user->assignRole('PPIC');
            $ppicUsers[] = $user;
        }

        // Create sessions for each PPIC user
        $sessionCounts = [];
        foreach ($ppicUsers as $user) {
            $count = rand(1, 5);
            $sessionCounts[$user->id] = $count;

            for ($i = 0; $i < $count; $i++) {
                PpicMaterialCheck::factory()->create(['created_by' => $user->id]);
            }
        }

        // Verify each PPIC user sees only their own sessions
        foreach ($ppicUsers as $user) {
            $response = $this->actingAs($user)
                ->get(route('ppic.material-check.history'));

            $response->assertStatus(200);
            $checks = $response->viewData('checks')->items();

            // All returned checks should have created_by = user->id
            foreach ($checks as $check) {
                $this->assertEquals($user->id, $check->created_by,
                    "PPIC user {$user->id} should only see their own sessions");
            }

            // Count should match expected
            $this->assertCount(
                $sessionCounts[$user->id],
                $checks,
                "PPIC user {$user->id} should see exactly {$sessionCounts[$user->id]} sessions"
            );
        }
    }
}
