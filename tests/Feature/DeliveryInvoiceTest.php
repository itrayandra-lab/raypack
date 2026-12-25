<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderItem;
use App\Models\Invoice;
use App\Models\PoCustomer;
use App\Models\PoCustomerItem;
use App\Models\Product;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DeliveryInvoiceTest extends TestCase
{
    private User $sales;

    private PoCustomer $po;

    private PoCustomerItem $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 09:00:00'); // status jatuh tempo bergantung tanggal hari ini
        Role::findOrCreate('sales', 'web');
        $this->sales = User::create(['name' => 'Sales', 'email' => 's@t.test', 'password' => 'x']);
        $this->sales->assignRole('sales');

        $customer = Customer::create(['code' => 'C1', 'name' => 'PT Maju', 'top_days' => 14, 'is_pkp' => true]);
        $product = Product::create(['sku' => 'P1', 'name' => 'Botol', 'origin_type' => 'LOKAL', 'unit' => 'pcs', 'moq' => 1, 'last_hpp' => 1000]);
        $this->po = PoCustomer::create([
            'po_number' => 'POC/202612/0001', 'customer_po_ref' => 'REF-1', 'customer_id' => $customer->id,
            'po_date' => '2026-12-01', 'status' => 'OPEN',
        ]);
        $this->item = $this->po->items()->create([
            'product_id' => $product->id, 'qty' => 10, 'delivered_qty' => 0,
            'hpp' => 1000, 'jis_amount' => 300, 'margin' => 200, 'selling_price' => 1500,
        ]);
    }

    public function test_partial_delivery_reduces_remaining_qty_and_sets_status(): void
    {
        $this->actingAs($this->sales)->post(route('delivery-orders.store', $this->po), [
            'delivery_date' => '2026-12-05',
            'qty' => [$this->item->id => 4],
        ])->assertSessionHasNoErrors();

        $this->assertSame(4, $this->item->fresh()->delivered_qty);
        $this->assertSame(6, $this->item->fresh()->remainingQty());
        $this->assertSame('PARTIAL_DELIVERED', $this->po->fresh()->status);

        // Melebihi sisa ditolak.
        $this->actingAs($this->sales)->post(route('delivery-orders.store', $this->po), [
            'delivery_date' => '2026-12-06',
            'qty' => [$this->item->id => 7],
        ])->assertSessionHas('error');
        $this->assertSame(4, $this->item->fresh()->delivered_qty);
    }

    public function test_only_delivered_orders_can_be_invoiced_with_ppn_dp_and_due_date(): void
    {
        $do = DeliveryOrder::create([
            'do_number' => 'DO/202612/0001', 'po_customer_id' => $this->po->id,
            'delivery_date' => '2026-12-05', 'status' => 'DELIVERED',
        ]);
        DeliveryOrderItem::create(['delivery_order_id' => $do->id, 'po_customer_item_id' => $this->item->id, 'qty_shipped' => 4]);

        $this->actingAs($this->sales)->post(route('invoices.store', $this->po), [
            'delivery_order_ids' => [$do->id],
            'invoice_date' => '2026-12-10',
            'dp_amount' => 1000,
        ])->assertSessionHasNoErrors();

        $inv = Invoice::firstOrFail();
        $this->assertSame(6000.0, (float) $inv->subtotal);      // 4 x 1500
        $this->assertSame(660.0, (float) $inv->tax_amount);     // PPN 11% (PKP)
        $this->assertSame(5660.0, (float) $inv->total_amount);  // 6000 + 660 - 1000
        $this->assertSame(1200.0, (float) $inv->jis_amount);    // 4 x 300
        $this->assertSame('2026-12-24', $inv->due_date->format('Y-m-d')); // 10 Dec + TOP 14
        $this->assertSame('UNPAID', $inv->payment_status);
    }

    public function test_draft_delivery_order_cannot_be_invoiced(): void
    {
        $do = DeliveryOrder::create([
            'do_number' => 'DO/202612/0002', 'po_customer_id' => $this->po->id,
            'delivery_date' => '2026-12-05', 'status' => 'DRAFT',
        ]);
        DeliveryOrderItem::create(['delivery_order_id' => $do->id, 'po_customer_item_id' => $this->item->id, 'qty_shipped' => 2]);

        $this->actingAs($this->sales)->post(route('invoices.store', $this->po), [
            'delivery_order_ids' => [$do->id],
            'invoice_date' => '2026-12-10',
        ])->assertSessionHas('error');

        $this->assertSame(0, Invoice::count());
    }
}
