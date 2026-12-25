<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderItem;
use App\Models\Invoice;
use App\Models\PoCustomer;
use App\Models\PoSupplier;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PoSupplierService;
use App\Services\ReportingService;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReceiveAndReportTest extends TestCase
{
    private function user(string $role): User
    {
        Role::findOrCreate($role, 'web');
        $user = User::create(['name' => $role, 'email' => "{$role}@t.test", 'password' => 'x']);
        $user->assignRole($role);

        return $user;
    }

    public function test_received_po_supplier_updates_landed_hpp_and_profit_report(): void
    {
        $customer = Customer::create(['code' => 'C1', 'name' => 'PT Maju', 'top_days' => 30, 'is_pkp' => false]);
        $supplier = Supplier::create(['code' => 'S1', 'name' => 'Pabrik Impor', 'origin_type' => 'IMPORT', 'currency' => 'USD', 'exchange_rate' => 16000]);
        $product = Product::create(['sku' => 'P1', 'name' => 'Botol', 'origin_type' => 'IMPORT', 'unit' => 'pcs', 'moq' => 1, 'last_hpp' => 0]);

        $po = PoCustomer::create(['po_number' => 'POC/1', 'customer_po_ref' => 'R1', 'customer_id' => $customer->id, 'po_date' => '2026-12-01', 'status' => 'OPEN']);
        $item = $po->items()->create(['product_id' => $product->id, 'qty' => 10, 'delivered_qty' => 0, 'hpp' => 0, 'jis_amount' => 500, 'margin' => 1000, 'selling_price' => 7000]);

        // Harga beli 0.25 USD x kurs 16000 = Rp 4.000; ongkir 10.000 + bea 5.000 dibagi 10 unit = Rp 1.500 -> HPP Rp 5.500
        $posup = PoSupplier::create([
            'po_supplier_number' => 'POS/1', 'po_customer_id' => $po->id, 'supplier_id' => $supplier->id, 'po_date' => '2026-12-02',
            'exchange_rate' => 16000, 'freight_cost' => 10000, 'import_duty' => 5000, 'status' => 'ORDERED', 'total_amount' => 0,
        ]);
        $posup->items()->create(['po_customer_item_id' => $item->id, 'product_id' => $product->id, 'qty' => 10, 'unit_cost' => 0.25, 'subtotal' => 2.5]);
        app(PoSupplierService::class)->recalculateTotal($posup);

        $this->actingAs($this->user('purchasing'))->post(route('po-suppliers.receive', $posup))->assertSessionHas('ok');

        $this->assertSame(5500.0, (float) $product->fresh()->last_hpp);
        $this->assertSame(5500.0, (float) $item->fresh()->hpp);
        $this->assertSame('RECEIVED', $posup->fresh()->status);
        $this->assertSame(55000, (int) $posup->fresh()->total_amount); // 2.5 x 16000 (40.000) + ongkir + bea

        // Kirim 10 unit, tagih, lalu cek laporan keuntungan: laba = omzet - HPP - JIS.
        $do = DeliveryOrder::create(['do_number' => 'DO/1', 'po_customer_id' => $po->id, 'delivery_date' => '2026-12-05', 'status' => 'DELIVERED']);
        DeliveryOrderItem::create(['delivery_order_id' => $do->id, 'po_customer_item_id' => $item->id, 'qty_shipped' => 10]);
        $inv = Invoice::create(['invoice_number' => 'INV/1', 'po_customer_id' => $po->id, 'invoice_date' => '2026-12-06', 'due_date' => '2027-01-05',
            'subtotal' => 15000, 'total_amount' => 15000, 'payment_status' => 'UNPAID', 'jis_amount' => 5000]);
        $inv->deliveryOrders()->attach($do->id);

        $rows = app(ReportingService::class)->profit('2026-12-01', '2026-12-31');
        $this->assertCount(1, $rows);
        $this->assertSame(70000.0, $rows->first()['omzet']); // 10 x 7000
        $this->assertSame(55000.0, $rows->first()['hpp']);   // 10 x 5500
        $this->assertSame(5000.0, $rows->first()['jis']);    // 10 x 500
        $this->assertSame(10000.0, $rows->first()['laba']);
    }

    public function test_sales_cannot_open_supplier_purchase_orders_or_reports(): void
    {
        $sales = $this->user('sales');

        $this->actingAs($sales)->get(route('po-suppliers.index'))->assertForbidden();
        $this->actingAs($sales)->get(route('reports.profit'))->assertForbidden();
        $this->actingAs($sales)->get(route('settings.edit'))->assertForbidden();
    }
}
