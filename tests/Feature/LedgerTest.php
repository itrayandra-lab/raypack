<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PoCustomer;
use App\Models\PoSupplier;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ReportingService;
use App\Services\StockService;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Hutang supplier, pembatalan pembayaran, stok, umur piutang, dan riwayat aktivitas.
class LedgerTest extends TestCase
{
    private Product $product;

    private PoCustomer $po;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-09-16 09:00:00');
        $customer = Customer::create(['code' => 'A00101', 'name' => 'PT Uji', 'top_days' => 0, 'is_pkp' => false]);
        $this->product = Product::create(['sku' => 'P1', 'name' => 'Botol', 'origin_type' => 'IMPORT', 'unit' => 'pcs', 'moq' => 1, 'last_hpp' => 1000]);
        $this->po = PoCustomer::create(['po_number' => 'POC/1', 'customer_po_ref' => 'R1', 'customer_id' => $customer->id, 'po_date' => '2026-09-01', 'status' => 'OPEN']);
        $this->po->items()->create(['product_id' => $this->product->id, 'qty' => 100, 'delivered_qty' => 0, 'hpp' => 1000, 'jis_amount' => 500, 'margin' => 500, 'selling_price' => 2000]);
    }

    private function user(string $role): User
    {
        Role::findOrCreate($role, 'web');
        $user = User::firstOrCreate(['email' => "{$role}@t.test"], ['name' => $role, 'password' => 'x']);
        $user->assignRole($role);

        return $user;
    }

    private function supplierOrder(int $qty = 150): PoSupplier
    {
        $supplier = Supplier::create(['code' => 'S1', 'name' => 'Pabrik', 'origin_type' => 'IMPORT', 'currency' => 'RMB', 'exchange_rate' => 2250]);
        $this->actingAs($this->user('owner'))->post(route('po-suppliers.store'), [
            'supplier_id' => $supplier->id, 'po_date' => '2026-09-16', 'exchange_rate' => 2250, 'freight_cost' => 100000,
            'items' => [['product_id' => $this->product->id, 'qty' => $qty, 'unit_cost' => 2]],
        ])->assertSessionHasNoErrors();

        return PoSupplier::firstOrFail();
    }

    public function test_supplier_debt_is_paid_in_parts_voided_and_protected(): void
    {
        $order = $this->supplierOrder();
        $pay = fn (float $amount) => $this->post(route('po-suppliers.pay', $order), ['paid_at' => '2026-09-16', 'amount' => $amount, 'exchange_rate' => 2300, 'label' => 'DP']);

        $this->actingAs($this->user('finance'));
        $pay(90)->assertSessionHas('error'); // masih Draft
        $order->update(['status' => 'ORDERED']);
        $pay(301)->assertSessionHas('error'); // hutang hanya harga barang, 300 RMB
        $pay(90)->assertSessionHas('ok');
        $order->refresh()->load('items', 'payments');
        $this->assertSame(210.0, $order->outstanding());
        $this->assertSame(207000.0, (float) $order->payments[0]->amount_idr);
        $this->assertSame(472500.0, app(ReportingService::class)->payables()->sum('remaining_idr'));

        $this->actingAs($this->user('owner'))->post(route('po-suppliers.cancel', $order))->assertSessionHas('error');
        $this->post(route('po-suppliers.payments.void', [$order, $order->payments[0]]), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post(route('po-suppliers.payments.void', [$order, $order->payments[0]]), ['reason' => 'salah nominal'])->assertSessionHas('ok');
        $this->assertSame(300.0, $order->fresh(['items', 'payments'])->outstanding());
        $this->post(route('po-suppliers.cancel', $order))->assertSessionHas('ok');

        $this->actingAs($this->user('purchasing'))->post(route('po-suppliers.pay', $order), [])->assertForbidden();
    }

    public function test_voided_customer_payment_recalculates_invoice(): void
    {
        $this->actingAs($this->user('owner'))->post(route('invoices.store', $this->po), ['basis' => 'PO', 'invoice_date' => '2026-07-01']);
        $invoice = Invoice::firstOrFail();
        $this->post(route('invoices.payment', $invoice), ['amount' => 200000]);
        $this->assertSame('PAID', $invoice->fresh()->payment_status);
        $payment = $invoice->payments()->firstOrFail();

        $this->actingAs($this->user('sales'))->post(route('invoices.payments.void', [$invoice, $payment]), ['reason' => 'x'])->assertForbidden();
        $this->actingAs($this->user('finance'))->post(route('invoices.payments.void', [$invoice, $payment]), ['reason' => 'salah invoice'])->assertSessionHas('ok');
        $this->assertSame(0.0, (float) $invoice->fresh()->paid_amount);
        $this->assertSame('OVERDUE', $invoice->fresh()->payment_status);
        $this->post(route('invoices.payments.void', [$invoice, $payment]), ['reason' => 'lagi'])->assertSessionHas('error');
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('salah invoice');

        $row = app(ReportingService::class)->receivables()->first();
        $this->assertSame(200000.0, $row['remaining']);
        $this->assertSame(77, $row['late']);
        $this->assertSame('61–90 hari', $row['bucket']);
        $this->get(route('reports.receivables', ['export' => 'excel']))->assertOk();
        $this->get(route('reports.payables', ['export' => 'excel']))->assertOk();
    }

    public function test_stock_follows_receipts_shipments_and_adjustments(): void
    {
        $stock = fn () => \Illuminate\Support\Arr::except(app(StockService::class)->summary([$this->product->id])[$this->product->id], 'free');
        $this->assertSame(['on_hand' => 0, 'incoming' => 0, 'to_ship' => 100, 'available' => -100], $stock());

        $order = $this->supplierOrder();
        $this->post(route('po-suppliers.order', $order));
        $this->assertSame(150, $stock()['incoming']);
        $this->post(route('po-suppliers.receive', $order));
        $this->assertSame(['on_hand' => 150, 'incoming' => 0, 'to_ship' => 100, 'available' => 50], $stock());

        $item = $this->po->items()->first();
        $this->post(route('delivery-orders.store', $this->po), ['delivery_date' => '2026-09-16', 'qty' => [$item->id => 40]]);
        $this->assertSame(150, $stock()['on_hand']); // masih Draft, belum keluar gudang
        $this->assertSame(100, $stock()['to_ship']);
        $this->post(route('delivery-orders.status', 1), ['status' => 'SHIPPED']);
        $this->assertSame(110, $stock()['on_hand']);
        $this->assertSame(60, $stock()['to_ship']);

        $this->post(route('stock.adjust', $this->product), ['adjusted_at' => '2026-09-16', 'qty' => -10, 'reason' => 'Rusak'])->assertSessionHas('ok');
        $this->post(route('stock.adjust', $this->product), ['adjusted_at' => '2026-09-16', 'qty' => 0, 'reason' => 'nol'])->assertSessionHasErrors('qty');
        $ledger = app(StockService::class)->ledger($this->product->id);
        $this->assertSame([150, 140, 100], $ledger->pluck('balance')->all());
        $this->get(route('stock.index'))->assertOk()->assertSee('Botol');
        $this->actingAs($this->user('sales'))->post(route('stock.adjust', $this->product), [])->assertForbidden();
        $this->get(route('stock.show', $this->product))->assertOk()->assertDontSee('Penyesuaian stok (');
    }

    public function test_changes_are_logged_and_only_owner_can_read_them(): void
    {
        $this->assertSame(0, ActivityLog::count()); // tanpa user login tidak dicatat
        $this->actingAs($this->user('owner'));
        ActivityLog::query()->delete();
        $this->product->update(['name' => 'Botol Baru']);
        $this->user('owner')->update(['password' => 'rahasia-sekali']);

        $log = ActivityLog::where('subject_type', 'Product')->firstOrFail();
        $this->assertSame(['Botol', 'Botol Baru'], $log->changes['name']);
        $this->assertStringNotContainsString('rahasia-sekali', ActivityLog::all()->toJson());
        $this->get(route('activity.index', ['q' => 'Botol']))->assertOk()->assertSee('Botol Baru');
        $this->actingAs($this->user('finance'))->get(route('activity.index'))->assertForbidden();
    }

    public function test_history_is_protected_and_currency_and_cost_stay_correct(): void
    {
        $order = $this->supplierOrder(900);
        $order->items()->create(['product_id' => $this->product->id, 'qty' => 100, 'unit_cost' => 5, 'subtotal' => 500]);
        $order->supplier->update(['currency' => 'USD']);
        $this->assertSame('RMB', $order->fresh()->currency); // mengubah supplier tidak mengubah PO lama

        $order->update(['freight_cost' => 0]);
        $this->post(route('po-suppliers.order', $order));
        $this->post(route('po-suppliers.receive', $order));
        $this->assertSame(5175.0, (float) $this->product->fresh()->last_hpp); // (900×4500 + 100×11250) / 1000
        $this->post(route('po-suppliers.cancel', $order))->assertSessionHas('error');

        $this->post(route('invoices.store', $this->po), ['basis' => 'PO', 'invoice_date' => '2026-09-16']);
        $invoice = Invoice::firstOrFail();
        $this->post(route('invoices.payment', $invoice), ['amount' => 1000]);
        $this->post(route('invoices.payments.void', [$invoice, $invoice->payments()->first()]), ['reason' => 'salah']);
        $this->delete(route('invoices.destroy', $invoice))->assertSessionHas('error');
        $this->assertSame(1, $invoice->payments()->count());

        $this->post(route('invoices.jis', $invoice), ['disbursed' => 1]);
        $this->travel(10)->days();
        $this->post(route('invoices.jis', $invoice), ['disbursed' => 1]);
        $this->assertSame('2026-09-16', $invoice->fresh()->jis_disbursed_at->toDateString());

        $loose = Product::create(['sku' => 'P2', 'name' => 'Lepas', 'origin_type' => 'LOKAL', 'unit' => 'pcs', 'moq' => 1, 'last_hpp' => 1]);
        $this->post(route('stock.adjust', $loose), ['adjusted_at' => '2026-09-16', 'qty' => 5, 'reason' => 'awal']);
        $this->delete(route('products.destroy', $loose))->assertSessionHas('error');

        $user = $this->user('sales');
        $this->actingAs($this->user('owner'))->put(route('users.update', $user), ['name' => $user->name, 'email' => $user->email, 'role' => 'finance']);
        $this->assertSame(['sales', 'finance'], ActivityLog::where('subject_type', 'User')->latest('id')->first()->changes['peran']);
    }
}
