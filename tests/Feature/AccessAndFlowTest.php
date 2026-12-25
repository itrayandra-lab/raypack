<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\Invoice;
use App\Models\PoCustomer;
use App\Models\PoSupplier;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Supplier;
use App\Models\User;
use App\Services\WorkflowService;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Hak akses per peran, pengaman akun, dan satu alur penuh dari penawaran sampai JIS disalurkan.
class AccessAndFlowTest extends TestCase
{
    private const ROLES = ['owner', 'sales', 'purchasing', 'finance'];

    private array $users = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-09-16 09:00:00');
        foreach (self::ROLES as $role) {
            $this->users[$role] = User::create(['name' => ucfirst($role), 'email' => "{$role}@t.test", 'password' => 'rahasia-123']);
            $this->users[$role]->assignRole(Role::findByName($role, 'web'));
        }
    }

    private function as(string $role): static
    {
        return $this->actingAs($this->users[$role]->fresh());
    }

    public function test_default_access_per_role_matches_the_table(): void
    {
        $customer = Customer::create(['code' => 'A1', 'name' => 'C', 'top_days' => 0, 'is_pkp' => false]);
        // halaman => peran (selain owner) yang boleh
        $table = [
            'dashboard' => ['sales', 'purchasing', 'finance'], 'search' => ['sales', 'purchasing', 'finance'],
            'customers.index' => ['sales'], 'customers.create' => ['sales'], 'suppliers.index' => ['purchasing'], 'suppliers.create' => ['purchasing'],
            'products.index' => ['sales', 'purchasing', 'finance'], 'products.create' => ['purchasing'], 'stock.index' => ['sales', 'purchasing', 'finance'],
            'quotations.index' => ['sales'], 'quotations.create' => ['sales'], 'po-customers.index' => ['sales', 'purchasing', 'finance'],
            'delivery-orders.index' => ['sales', 'finance'], 'invoices.index' => ['sales', 'finance'],
            'po-suppliers.index' => ['purchasing', 'finance'], 'po-suppliers.create' => ['purchasing'],
            'reports.profit' => ['finance'], 'reports.jis' => ['finance'], 'reports.zizah' => ['finance'], 'reports.receivables' => ['finance'], 'reports.payables' => ['finance'],
            'users.index' => [], 'users.create' => [], 'access.edit' => [], 'settings.edit' => [], 'activity.index' => [],
        ];
        foreach ($table as $route => $allowed) {
            foreach (self::ROLES as $role) {
                $expected = $role === 'owner' || in_array($role, $allowed, true) ? 200 : 403;
                $this->assertSame($expected, $this->as($role)->get(route($route))->status(), "$role -> $route");
            }
        }
        $this->as('purchasing')->delete(route('customers.destroy', $customer))->assertForbidden();
        $this->as('sales')->put(route('access.update'), [])->assertForbidden();
        $this->as('finance')->post(route('users.store'), [])->assertForbidden();
    }

    public function test_owner_can_change_access_and_it_takes_effect(): void
    {
        $this->as('purchasing')->get(route('customers.index'))->assertForbidden();
        $this->as('owner')->put(route('access.update'), ['access' => [
            'sales' => ['delivery.manage'], 'purchasing' => ['customers.manage'], 'finance' => ['stock.value', 'tidak.ada'],
        ]])->assertSessionHas('ok');

        $this->as('purchasing')->get(route('customers.index'))->assertOk();
        $this->as('purchasing')->get(route('dashboard'))->assertSee(route('customers.index'))->assertDontSee(route('suppliers.index'));
        $this->as('sales')->get(route('quotations.index'))->assertForbidden();
        $this->as('sales')->get(route('delivery-orders.index'))->assertOk(); // "lihat" ikut diberikan
        $this->as('finance')->get(route('invoices.index'))->assertForbidden();
        $this->as('owner')->get(route('quotations.index'))->assertOk();
        $this->assertDatabaseHas('activity_logs', ['subject_type' => 'Role', 'label' => 'Purchasing']);
        foreach (self::ROLES as $role) {
            $this->as($role)->get(route('dashboard'))->assertOk();
            $this->as($role)->get(route('search', ['q' => 'te']))->assertOk();
        }
    }

    public function test_deactivated_accounts_and_last_owner_are_protected(): void
    {
        $sales = $this->users['sales'];
        $edit = fn (User $u, array $extra) => $this->put(route('users.update', $u), $extra + ['name' => $u->name, 'email' => $u->email, 'role' => $u->getRoleNames()->first()]);

        $this->as('owner');
        $edit($sales, ['is_active' => 0])->assertSessionHas('ok');
        $this->actingAs($sales->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post('/login', ['email' => 'sales@t.test', 'password' => 'rahasia-123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->as('owner');
        $edit($this->users['owner'], ['is_active' => 0])->assertSessionHas('error');
        $edit($this->users['owner'], ['is_active' => 1, 'role' => 'sales'])->assertSessionHas('error');
        $this->delete(route('users.destroy', $this->users['owner']))->assertSessionHas('error');

        // Punya riwayat: tidak boleh dihapus.
        $this->as('finance')->post(route('password.update'), []);
        $this->users['finance']->fresh()->logChange('uji', 'a', 'b');
        $this->as('owner')->delete(route('users.destroy', $this->users['finance']))->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['email' => 'finance@t.test']);
    }

    /** Setiap tugas yang ditawarkan ke suatu peran harus benar-benar bisa dibuka peran itu. */
    private function tasks(): array
    {
        $seen = [];
        foreach (self::ROLES as $role) {
            $user = $this->users[$role]->fresh();
            $this->actingAs($user);
            $this->get(route('dashboard'))->assertOk();
            foreach (app(WorkflowService::class)->tasks($user) as $task) {
                $this->get($task['href'])->assertOk();
                $seen[$task['action']] = true;
            }
        }
        ksort($seen);

        return array_keys($seen);
    }

    public function test_full_flow_from_quotation_to_jis_keeps_every_document_connected(): void
    {
        $customer = Customer::create(['code' => 'A1', 'name' => 'Bening', 'top_days' => 0, 'is_pkp' => false]);
        $product = Product::create(['sku' => 'T40', 'name' => 'Tube 40g', 'origin_type' => 'IMPORT', 'unit' => 'pcs', 'moq' => 1, 'last_hpp' => 5000]);
        $supplier = Supplier::create(['code' => 'S1', 'name' => 'Pabrik', 'origin_type' => 'IMPORT', 'currency' => 'RMB', 'exchange_rate' => 2000]);

        $this->as('sales')->post(route('quotations.store'), ['customer_id' => $customer->id, 'quote_date' => '2026-09-16',
            'items' => [['product_id' => $product->id, 'qty' => 100, 'margin' => 1000]]])->assertSessionHasNoErrors();
        $quote = Quotation::firstOrFail();
        $this->assertSame(['Periksa & kirim'], $this->tasks());

        $this->as('sales')->post(route('quotations.send', $quote))->assertSessionHas('ok');
        $this->assertSame(['Setujui / revisi'], $this->tasks());
        $this->as('sales')->post(route('quotations.approve', $quote))->assertSessionHas('ok');
        $this->assertSame(['Jadikan PO'], $this->tasks());
        $this->as('sales')->post(route('quotations.convert', $quote), ['customer_po_ref' => 'PO-1', 'po_date' => '2026-09-16'])->assertSessionHasNoErrors();
        $po = PoCustomer::firstOrFail();
        $item = $po->items()->firstOrFail();
        $this->assertSame(['Buat PO Supplier', 'Buat invoice'], $this->tasks());

        $this->as('purchasing')->post(route('po-suppliers.store'), ['supplier_id' => $supplier->id, 'po_customer_id' => $po->id, 'po_date' => '2026-09-16', 'exchange_rate' => 2000,
            'items' => [['product_id' => $product->id, 'po_customer_item_id' => $item->id, 'qty' => 100, 'unit_cost' => 2]]])->assertSessionHasNoErrors();
        $buy = PoSupplier::firstOrFail();
        $this->assertContains('Tandai dipesan', $this->tasks());
        $this->as('purchasing')->post(route('po-suppliers.order', $buy))->assertSessionHas('ok');
        $this->assertContains('Terima barang', $this->tasks());
        $this->assertContains('Bayar', $this->tasks());
        $this->as('purchasing')->post(route('po-suppliers.receive', $buy))->assertSessionHas('ok');
        $this->as('finance')->post(route('po-suppliers.pay', $buy), ['paid_at' => '2026-09-16', 'amount' => 200, 'exchange_rate' => 2000])->assertSessionHas('ok');
        $this->assertSame(['Buat Surat Jalan', 'Buat invoice'], $this->tasks());

        $this->as('sales')->post(route('delivery-orders.store', $po), ['delivery_date' => '2026-09-16', 'qty' => [$item->id => 100]])->assertSessionHasNoErrors();
        $do = DeliveryOrder::firstOrFail();
        $this->assertContains('Tandai dikirim', $this->tasks());
        $this->as('sales')->post(route('delivery-orders.status', $do), ['status' => 'SHIPPED'])->assertSessionHas('ok');
        $this->assertContains('Tandai diterima', $this->tasks());
        $this->as('sales')->post(route('delivery-orders.status', $do), ['status' => 'DELIVERED'])->assertSessionHas('ok');
        $this->assertSame(['Buat invoice'], $this->tasks());

        $this->as('sales')->post(route('invoices.store', $po), ['basis' => 'PO', 'invoice_date' => '2026-09-16'])->assertSessionHasNoErrors();
        $invoice = Invoice::firstOrFail();
        $this->assertSame(['Catat bayar'], $this->tasks());
        $this->as('finance')->post(route('invoices.payment', $invoice), ['amount' => $invoice->total_amount])->assertSessionHas('ok');
        $this->assertSame(['Verifikasi'], $this->tasks());
        $this->as('finance')->post(route('invoices.verify', $invoice))->assertSessionHas('ok');
        $this->assertSame(['Tandai disalurkan'], $this->tasks());
        $this->as('finance')->post(route('invoices.jis', $invoice), ['disbursed' => 1])->assertSessionHas('ok');
        $this->assertSame([], $this->tasks());

        $states = array_column(app(WorkflowService::class)->flow($this->users['owner'], $po->fresh()), 'state');
        $this->assertSame(array_fill(0, 6, 'done'), $states);
        foreach (self::ROLES as $role) {
            $this->as($role)->get(route('po-customers.show', $po))->assertOk()->assertSee('Alur dokumen');
        }
    }
}
