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
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GuardsTest extends TestCase
{
    private Customer $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 09:00:00');
        $this->customer = Customer::create(['code' => 'C1', 'name' => 'PT Maju', 'top_days' => 14, 'is_pkp' => false]);
        $this->product = Product::create(['sku' => 'P1', 'name' => 'Botol', 'origin_type' => 'LOKAL', 'unit' => 'pcs', 'moq' => 1, 'last_hpp' => 1000]);
    }

    private function user(string $role): User
    {
        Role::findOrCreate($role, 'web');
        $user = User::firstOrCreate(['email' => "{$role}@t.test"], ['name' => $role, 'password' => 'x']);
        $user->assignRole($role);

        return $user;
    }

    private function po(int $qty = 10): PoCustomer
    {
        $po = PoCustomer::create(['po_number' => 'POC/1', 'customer_po_ref' => 'R1', 'customer_id' => $this->customer->id, 'po_date' => '2026-12-01', 'status' => 'OPEN']);
        $po->items()->create(['product_id' => $this->product->id, 'qty' => $qty, 'delivered_qty' => 0, 'hpp' => 1000, 'jis_amount' => 300, 'margin' => 200, 'selling_price' => 1500]);

        return $po;
    }

    public function test_deleting_draft_delivery_order_returns_quantity(): void
    {
        $po = $this->po();
        $item = $po->items()->first();
        $this->actingAs($this->user('sales'))->post(route('delivery-orders.store', $po), ['delivery_date' => '2026-12-05', 'qty' => [$item->id => 10]]);
        $this->assertSame('COMPLETED', $po->fresh()->status);

        $this->delete(route('delivery-orders.destroy', DeliveryOrder::firstOrFail()))->assertSessionHas('ok');

        $this->assertSame(0, $item->fresh()->delivered_qty);
        $this->assertSame('OPEN', $po->fresh()->status);
    }

    public function test_dp_cannot_exceed_invoice_value_and_full_dp_is_paid(): void
    {
        $po = $this->po();
        $item = $po->items()->first();
        $do = DeliveryOrder::create(['do_number' => 'DO/1', 'po_customer_id' => $po->id, 'delivery_date' => '2026-12-05', 'status' => 'DELIVERED']);
        $do->items()->create(['po_customer_item_id' => $item->id, 'qty_shipped' => 2]);
        $data = ['delivery_order_ids' => [$do->id], 'invoice_date' => '2026-12-10'];

        $this->actingAs($this->user('sales'))->post(route('invoices.store', $po), $data + ['dp_amount' => 3001])->assertSessionHas('error');
        $this->assertSame(0, Invoice::count());

        $this->post(route('invoices.store', $po), $data + ['dp_amount' => 3000])->assertSessionHas('ok');
        $this->assertSame('PAID', Invoice::firstOrFail()->payment_status);
    }

    public function test_payment_cannot_exceed_remaining_amount(): void
    {
        $po = $this->po();
        $invoice = Invoice::create(['invoice_number' => 'INV/1', 'po_customer_id' => $po->id, 'invoice_date' => '2026-11-01', 'due_date' => '2026-11-15', 'total_amount' => 1000.30, 'payment_status' => 'UNPAID']);
        $finance = $this->user('finance');

        $this->actingAs($finance)->get(route('invoices.index'))->assertOk();
        $this->assertSame('OVERDUE', $invoice->fresh()->payment_status);

        $this->post(route('invoices.payment', $invoice), ['amount' => 1000.31])->assertSessionHas('error');
        $this->post(route('invoices.payment', $invoice), ['amount' => 1000.10])->assertSessionHas('ok');
        $this->assertSame('PARTIAL', $invoice->fresh()->payment_status);
        // Sisa pecahan di bawah Rp 1 (akibat PPN) tetap bisa dilunasi.
        $this->post(route('invoices.payment', $invoice), ['amount' => $invoice->fresh()->remainingAmount()])->assertSessionHas('ok');
        $this->assertSame('PAID', $invoice->fresh()->payment_status);
    }

    public function test_po_supplier_cannot_exceed_customer_po_even_when_split_into_rows(): void
    {
        $po = $this->po(10);
        $item = $po->items()->first();
        $supplier = Supplier::create(['code' => 'S1', 'name' => 'Pabrik', 'origin_type' => 'LOKAL', 'currency' => 'IDR', 'exchange_rate' => 1]);
        $row = ['product_id' => $this->product->id, 'po_customer_item_id' => $item->id, 'qty' => 6, 'unit_cost' => 900];
        $data = ['supplier_id' => $supplier->id, 'po_customer_id' => $po->id, 'po_date' => '2026-12-05', 'exchange_rate' => 1];

        $this->actingAs($this->user('purchasing'))->post(route('po-suppliers.store'), $data + ['items' => [$row, $row]])->assertSessionHas('error');
        $this->assertSame(0, PoSupplier::count());

        $this->post(route('po-suppliers.store'), $data + ['items' => [$row]])->assertSessionHas('ok');

        // Produk yang sudah dipakai di PO Supplier tidak bisa dihapus (dulu memicu error 500).
        $this->delete(route('products.destroy', $this->product))->assertSessionHas('error');
    }

    public function test_superseded_quotation_cannot_be_approved(): void
    {
        $q = Quotation::create(['quote_number' => 'QT/1', 'customer_id' => $this->customer->id, 'quote_date' => '2026-12-01', 'status' => 'SENT']);
        $q->items()->create(['product_id' => $this->product->id, 'qty' => 1, 'hpp' => 1000, 'jis_amount' => 300, 'margin' => 100, 'selling_price' => 1400]);
        $sales = $this->user('sales');

        $this->actingAs($sales)->post(route('quotations.revise', $q))->assertSessionHas('ok');
        $this->post(route('quotations.approve', $q))->assertSessionHas('error');
        $this->assertSame('SENT', $q->fresh()->status);

        $this->getJson(route('quotations.previous-price', ['customer_id' => $this->customer->id, 'product_id' => $this->product->id]))
            ->assertOk()->assertJson(['price' => 1400]);
    }

    public function test_every_role_can_open_its_dashboard_and_po_without_forbidden_links(): void
    {
        $po = $this->po();
        foreach (['owner', 'sales', 'purchasing', 'finance'] as $role) {
            $user = $this->user($role);
            foreach ([route('dashboard'), route('po-customers.show', $po), route('password.edit'), route('products.index')] as $url) {
                $html = $this->actingAs($user)->get($url)->assertOk()->getContent();
                preg_match_all('/<a [^>]*href="(http:\/\/[^"]+)"/', $html, $links);
                foreach (array_unique($links[1]) as $link) {
                    $status = $this->actingAs($user)->get(html_entity_decode($link))->getStatusCode();
                    $this->assertNotSame(403, $status, "{$role} melihat tautan terlarang {$link} di {$url}");
                }
            }
        }
    }

    public function test_password_change_requires_current_password(): void
    {
        $user = $this->user('sales');
        $user->update(['password' => 'rahasia-lama']);
        $new = ['password' => 'rahasia-baru', 'password_confirmation' => 'rahasia-baru'];

        $this->actingAs($user)->put(route('password.update'), ['current_password' => 'salah'] + $new)->assertSessionHasErrors('current_password');
        $this->put(route('password.update'), ['current_password' => 'rahasia-lama'] + $new)->assertSessionHas('ok');
    }
}
