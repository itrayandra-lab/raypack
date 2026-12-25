<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderExtra;
use App\Models\Invoice;
use App\Models\PoCustomer;
use App\Models\PoSupplier;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Models\User;
use App\Services\WorkflowService;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Kasus sudut daftar tugas dan alur dokumen: stok bersama, pembelian sebagian, tagihan sebagian, pembatalan.
class WorkflowLogicTest extends TestCase
{
    private User $owner;

    private Customer $customer;

    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-09-16 09:00:00');
        $this->owner = User::create(['name' => 'Owner', 'email' => 'o@w.test', 'password' => 'rahasia-123']);
        $this->owner->assignRole(Role::findByName('owner', 'web'));
        $this->actingAs($this->owner);
        $this->customer = Customer::create(['code' => 'A1', 'name' => 'Bening', 'top_days' => 0, 'is_pkp' => false]);
        $this->supplier = Supplier::create(['code' => 'S1', 'name' => 'Pabrik', 'origin_type' => 'LOKAL', 'currency' => 'IDR', 'exchange_rate' => 1]);
    }

    private function product(string $sku, int $stock = 0): Product
    {
        $product = Product::create(['sku' => $sku, 'name' => $sku, 'origin_type' => 'LOKAL', 'unit' => 'pcs', 'moq' => 1, 'last_hpp' => 1000]);
        if ($stock) {
            StockAdjustment::create(['product_id' => $product->id, 'qty' => $stock, 'reason' => 'awal', 'adjusted_at' => '2026-09-01', 'created_by' => $this->owner->id]);
        }

        return $product;
    }

    private function quote(array $items): Quotation
    {
        $this->post(route('quotations.store'), ['customer_id' => $this->customer->id, 'quote_date' => '2026-09-16',
            'items' => array_map(fn ($i) => ['product_id' => $i[0]->id, 'qty' => $i[1], 'margin' => 1000], $items)])->assertSessionHasNoErrors();

        return Quotation::latest('id')->first();
    }

    private function order(array $items): PoCustomer
    {
        $quote = $this->quote($items);
        $this->post(route('quotations.send', $quote));
        $this->post(route('quotations.approve', $quote));
        $this->post(route('quotations.convert', $quote), ['customer_po_ref' => 'R'.$quote->id, 'po_date' => '2026-09-16'])->assertSessionHasNoErrors();

        return PoCustomer::latest('id')->first();
    }

    private function ship(PoCustomer $po, int $qty, bool $deliver = false): void
    {
        $this->post(route('delivery-orders.store', $po), ['delivery_date' => '2026-09-16', 'qty' => [$po->items->first()->id => $qty]])->assertSessionHasNoErrors();
        if ($deliver) {
            $do = DeliveryOrder::latest('id')->first();
            $this->post(route('delivery-orders.status', $do), ['status' => 'SHIPPED']);
            $this->post(route('delivery-orders.status', $do), ['status' => 'DELIVERED']);
        }
    }

    private function actions(PoCustomer $po): array
    {
        return app(WorkflowService::class)->tasks($this->owner, $po->fresh())->pluck('action')->all();
    }

    private function flow(PoCustomer $po, ?User $user = null): array
    {
        return collect(app(WorkflowService::class)->flow($user ?? $this->owner, $po->fresh()))->keyBy('label')->all();
    }

    public function test_stock_is_promised_only_once(): void
    {
        $tube = $this->product('T', 100);
        $first = $this->order([[$tube, 100]]);
        $second = $this->order([[$tube, 100]]);

        $this->assertContains('Buat Surat Jalan', $this->actions($first));
        $this->assertNotContains('Buat PO Supplier', $this->actions($first));
        $this->assertContains('Buat PO Supplier', $this->actions($second));
        $this->assertNotContains('Buat Surat Jalan', $this->actions($second));

        $this->ship($first, 100); // masih draft, barangnya tetap tidak boleh dijanjikan lagi
        $this->assertContains('Buat PO Supplier', $this->actions($second));
        $this->assertNotContains('Buat Surat Jalan', $this->actions($second));
    }

    public function test_buying_only_part_of_an_order_keeps_the_shortage_visible(): void
    {
        [$a, $b] = [$this->product('A'), $this->product('B')];
        $po = $this->order([[$a, 10], [$b, 10]]);
        $buy = fn (array $items) => $this->post(route('po-suppliers.store'), ['supplier_id' => $this->supplier->id, 'po_customer_id' => $po->id, 'po_date' => '2026-09-16', 'exchange_rate' => 1,
            'items' => array_map(fn ($i) => ['product_id' => $i->product_id, 'po_customer_item_id' => $i->id, 'qty' => 10, 'unit_cost' => 1000], $items)])->assertSessionHasNoErrors();

        $buy([$po->items[0]]);
        $this->assertContains('Buat PO Supplier', $this->actions($po));
        $buy([$po->items[1]]);
        $this->assertNotContains('Buat PO Supplier', $this->actions($po));

        // Sudah dipesan penuh lalu barangnya hilang: arahkan ke PO stok gudang, bukan halaman buntu.
        foreach (PoSupplier::all() as $p) {
            $this->post(route('po-suppliers.order', $p));
            $this->post(route('po-suppliers.receive', $p));
        }
        StockAdjustment::create(['product_id' => $a->id, 'qty' => -10, 'reason' => 'rusak', 'adjusted_at' => '2026-09-16', 'created_by' => $this->owner->id]);
        $task = app(WorkflowService::class)->tasks($this->owner, $po->fresh())->firstWhere('action', 'Buat PO Supplier');
        $this->assertSame(route('po-suppliers.create'), $task['href']);
        $this->get($task['href'])->assertOk();
    }

    public function test_parts_only_delivery_is_not_billed_and_partial_billing_is_not_paid_in_full(): void
    {
        $po = $this->order([[$this->product('T', 100), 100]]);
        $this->ship($po, 50, true);
        $this->post(route('invoices.store', $po), ['basis' => 'SJ', 'delivery_order_ids' => [DeliveryOrder::first()->id], 'invoice_date' => '2026-09-16'])->assertSessionHasNoErrors();
        $invoice = Invoice::firstOrFail();
        $this->post(route('invoices.payment', $invoice), ['amount' => $invoice->total_amount]);

        $this->assertSame('now', $this->flow($po)['Tagihan']['state']);
        $this->assertSame('Sebagian belum ditagih', $this->flow($po)['Lunas']['note']);

        $this->post(route('delivery-orders.store', $po), ['delivery_date' => '2026-09-16',
            'extras' => [['kind' => array_key_first(DeliveryOrderExtra::KINDS), 'description' => 'Cap', 'qty' => 5]]])->assertSessionHasNoErrors();
        $parts = DeliveryOrder::latest('id')->first();
        $this->assertSame(0, $parts->items()->count());
        $this->post(route('delivery-orders.status', $parts), ['status' => 'SHIPPED']);
        $this->post(route('delivery-orders.status', $parts), ['status' => 'DELIVERED']);
        $this->assertNotContains('Tagih', $this->actions($po));
    }

    public function test_cancelled_order_brings_the_quotation_task_back(): void
    {
        $po = $this->order([[$this->product('T'), 10]]);
        $this->post(route('po-customers.cancel', $po))->assertSessionHas('ok');
        $quote = $po->quotation;
        $this->assertContains('Jadikan PO', app(WorkflowService::class)->tasks($this->owner)->pluck('action')->all());
        $this->get(route('quotations.show', $quote))->assertOk()->assertSee('Belum ada PO');
    }

    public function test_voiding_a_payment_removes_verification_and_money_is_hidden_without_permission(): void
    {
        $po = $this->order([[$this->product('T', 10), 10]]);
        $this->post(route('invoices.store', $po), ['basis' => 'PO', 'invoice_date' => '2026-09-16']);
        $invoice = Invoice::firstOrFail();
        $purchasing = User::create(['name' => 'P', 'email' => 'p@w.test', 'password' => 'rahasia-123']);
        $purchasing->assignRole(Role::findByName('purchasing', 'web'));
        $this->assertSame('Belum lunas', $this->flow($po, $purchasing)['Lunas']['note']);

        $this->post(route('invoices.payment', $invoice), ['amount' => $invoice->total_amount]);
        $this->post(route('invoices.verify', $invoice));
        $this->post(route('invoices.payments.void', [$invoice, $invoice->payments()->first()]), ['reason' => 'salah'])->assertSessionHas('ok');
        $this->assertNull($invoice->fresh()->verified_at);
    }

    public function test_create_buttons_and_pickers_only_offer_what_can_be_processed(): void
    {
        $po = $this->order([[$this->product('T', 100), 100]]);
        $show = fn () => $this->get(route('po-customers.show', $po))->assertOk();

        $show()->assertSee(route('invoices.create', $po))->assertSee(route('po-suppliers.create', $po));
        $this->get(route('invoices.pick'))->assertOk()->assertSee($po->po_number);
        $this->get(route('delivery-orders.pick'))->assertOk()->assertSee($po->po_number);

        $this->ship($po, 100, true);
        $this->post(route('invoices.store', $po), ['basis' => 'PO', 'invoice_date' => '2026-09-16'])->assertSessionHasNoErrors();
        $show()->assertDontSee(route('invoices.create', $po))->assertDontSee(route('po-suppliers.create', $po));
        $this->get(route('invoices.pick'))->assertDontSee($po->po_number);

        $quote = $this->quote([[$this->product('U'), 5]]);
        $this->get(route('po-customers.pick'))->assertDontSee($quote->quote_number);
        $this->post(route('quotations.send', $quote));
        $this->post(route('quotations.approve', $quote));
        $this->get(route('po-customers.pick'))->assertSee($quote->quote_number);
        $this->get(route('po-customers.pick', ['q' => 'tidak-ada']))->assertDontSee($quote->quote_number);
        $this->get(route('stock.pick'))->assertOk()->assertSee('U');
    }
}
