<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderItem;
use App\Models\Invoice;
use App\Models\PoCustomer;
use App\Models\PoSupplier;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Supplier;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PagesSmokeTest extends TestCase
{
    public function test_owner_can_open_every_module_page_and_pdf(): void
    {
        $this->withoutExceptionHandling(); // tampilkan error asli, bukan hanya 500
        Role::findOrCreate('owner', 'web');
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@t.test', 'password' => 'x']);
        $owner->assignRole('owner');

        $customer = Customer::create(['code' => 'C1', 'name' => 'PT Maju', 'top_days' => 30, 'is_pkp' => true]);
        $supplier = Supplier::create(['code' => 'S1', 'name' => 'Pabrik Impor', 'origin_type' => 'IMPORT', 'currency' => 'USD', 'exchange_rate' => 16000, 'country' => 'China']);
        $product = Product::create(['sku' => 'P1', 'name' => 'Botol Airless 30ml', 'origin_type' => 'IMPORT', 'unit' => 'pcs', 'moq' => 100, 'last_hpp' => 5000]);

        $quotation = Quotation::create(['quote_number' => 'QT/202612/0001', 'customer_id' => $customer->id, 'quote_date' => '2026-12-01', 'status' => 'APPROVED']);
        $quotation->items()->create(['product_id' => $product->id, 'qty' => 10, 'hpp' => 5000, 'jis_amount' => 500, 'margin' => 1000, 'selling_price' => 6500]);

        // Quotation kedua (APPROVED, belum dikonversi) khusus untuk halaman konversi.
        $approvedOnly = Quotation::create(['quote_number' => 'QT/202612/0002', 'customer_id' => $customer->id, 'quote_date' => '2026-12-01', 'status' => 'APPROVED']);
        $approvedOnly->items()->create(['product_id' => $product->id, 'qty' => 5, 'hpp' => 5000, 'jis_amount' => 500, 'margin' => 1000, 'selling_price' => 6500]);

        $po = PoCustomer::create(['po_number' => 'POC/202612/0001', 'customer_po_ref' => 'REF-1', 'quotation_id' => $quotation->id, 'customer_id' => $customer->id, 'po_date' => '2026-12-02', 'status' => 'OPEN']);
        $poItem = $po->items()->create(['product_id' => $product->id, 'qty' => 10, 'delivered_qty' => 0, 'hpp' => 5000, 'jis_amount' => 500, 'margin' => 1000, 'selling_price' => 6500]);

        $posup = PoSupplier::create(['po_supplier_number' => 'POS/202612/0001', 'po_customer_id' => $po->id, 'supplier_id' => $supplier->id, 'po_date' => '2026-12-02', 'exchange_rate' => 16000, 'status' => 'DRAFT', 'total_amount' => 0]);
        $posup->items()->create(['po_customer_item_id' => $poItem->id, 'product_id' => $product->id, 'qty' => 10, 'unit_cost' => 0.25, 'subtotal' => 2.5]);

        $do = DeliveryOrder::create(['do_number' => 'DO/202612/0001', 'po_customer_id' => $po->id, 'delivery_date' => '2026-12-05', 'status' => 'DELIVERED']);
        DeliveryOrderItem::create(['delivery_order_id' => $do->id, 'po_customer_item_id' => $poItem->id, 'qty_shipped' => 10]);

        $invoice = Invoice::create(['invoice_number' => 'INV/202612/0001', 'po_customer_id' => $po->id, 'invoice_date' => '2026-12-06', 'due_date' => '2027-01-05',
            'subtotal' => 65000, 'tax_amount' => 7150, 'dp_amount' => 0, 'total_amount' => 72150, 'paid_amount' => 0, 'jis_amount' => 5000, 'payment_status' => 'UNPAID']);
        $invoice->deliveryOrders()->attach($do->id);

        $urls = [
            'dashboard', 'customers.index', 'customers.create', 'suppliers.index', 'suppliers.create', 'products.index', 'products.create',
            'quotations.index', 'quotations.create', 'quotations.show', 'quotations.pdf', 'quotations.convert.form', 'po-customers.index', 'po-customers.show',
            'po-suppliers.index', 'po-suppliers.create', 'po-suppliers.show', 'po-suppliers.pdf', 'delivery-orders.index', 'delivery-orders.show',
            'delivery-orders.pdf', 'delivery-orders.create', 'invoices.index', 'invoices.create', 'invoices.show', 'invoices.pdf',
            'reports.profit', 'reports.jis', 'reports.zizah', 'reports.zizah', 'settings.edit',
        ];
        $params = [
            'customers.edit' => fn () => [$customer], 'quotations.show' => fn () => [$quotation], 'quotations.pdf' => fn () => [$quotation],
            'quotations.convert.form' => fn () => [$approvedOnly], 'po-customers.show' => fn () => [$po], 'po-suppliers.show' => fn () => [$posup],
            'po-suppliers.pdf' => fn () => [$posup], 'delivery-orders.show' => fn () => [$do], 'delivery-orders.pdf' => fn () => [$do],
            'delivery-orders.create' => fn () => [$po], 'invoices.show' => fn () => [$invoice], 'invoices.pdf' => fn () => [$invoice],
            'invoices.create' => fn () => [$po], 'po-suppliers.create' => fn () => [$po],
        ];

        foreach (array_unique($urls) as $name) {
            $args = isset($params[$name]) ? ($params[$name])() : [];
            $response = $this->actingAs($owner)->get(route($name, $args));
            $this->assertTrue($response->isOk() || $response->isRedirect(), "Gagal membuka {$name}: HTTP ".$response->getStatusCode());
        }
        // Halaman Excel juga harus berhasil.
        $this->actingAs($owner)->get(route('reports.profit', ['export' => 'excel']))->assertOk();
    }
}
