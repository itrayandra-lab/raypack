<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\Invoice;
use App\Models\PoCustomer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\User;
use App\Services\ReportingService;
use App\Support\Cartons;
use App\Support\PaymentSchedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Angka diambil dari dokumen asli Raypack (invoice pelunasan, packing list container).
class RaypackDocumentsTest extends TestCase
{
    private Customer $customer;

    private Product $tube;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-09-16 09:00:00');
        $this->customer = Customer::create(['code' => 'A00116', 'name' => 'Bening Indonesia', 'top_days' => 0, 'is_pkp' => false]);
        $this->tube = Product::create(['sku' => 'TUBE-40', 'name' => 'Tube 40g', 'specification' => 'ABL, matte gold', 'origin_type' => 'IMPORT', 'unit' => 'pcs', 'moq' => 10000, 'qty_per_carton' => 288, 'last_hpp' => 6000]);
    }

    private function user(string $role): User
    {
        Role::findOrCreate($role, 'web');
        $user = User::firstOrCreate(['email' => "{$role}@t.test"], ['name' => $role, 'password' => 'x', 'sales_code' => 'FL0001']);
        $user->assignRole($role);

        return $user;
    }

    private function quote(array $extra = []): array
    {
        return $extra + [
            'customer_id' => $this->customer->id, 'quote_date' => '2026-09-16', 'subject' => 'MASS PRODUCTION',
            'terms' => "Exclude tax\nProduksi 40 hari",
            'schedule' => [['percent' => 50, 'label' => 'DP'], ['percent' => 30, 'label' => 'Kirim'], ['percent' => 20, 'label' => 'Sampai']],
            'items' => [
                ['product_id' => $this->tube->id, 'qty' => 10000, 'margin' => 900, 'specification' => '', 'note' => ''],
                ['product_id' => $this->tube->id, 'qty' => 10000, 'margin' => 2000, 'note' => 'Opsi 2', 'is_option' => 1],
            ],
        ];
    }

    private function po(): PoCustomer
    {
        $po = PoCustomer::create(['po_number' => 'POC/1', 'customer_po_ref' => 'R1', 'customer_id' => $this->customer->id, 'po_date' => '2026-06-01', 'status' => 'OPEN', 'payment_schedule' => PaymentSchedule::DEFAULT]);
        $po->items()->create(['product_id' => $this->tube->id, 'qty' => 10000, 'delivered_qty' => 0, 'hpp' => 6000, 'jis_amount' => 500, 'margin' => 900, 'selling_price' => 7400]);

        return $po;
    }

    public function test_option_items_and_payment_schedule_flow_from_quotation_to_po(): void
    {
        $this->actingAs($this->user('owner'));
        $this->post(route('quotations.store'), $this->quote(['schedule' => [['percent' => 60, 'label' => 'DP']]]))->assertSessionHasErrors('schedule');
        $this->post(route('quotations.store'), $this->quote())->assertSessionHasNoErrors();

        $q = Quotation::with('items')->firstOrFail();
        $this->assertSame(74000000.0, $q->total()); // opsi tidak dijumlahkan
        $this->assertSame('ABL, matte gold', $q->items->first()->specification);
        $this->get(route('quotations.show', $q))->assertOk()->assertSee('Rp 37.000.000');
        $this->get(route('quotations.pdf', $q))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->post(route('quotations.send', $q));
        $this->post(route('quotations.approve', $q));
        $this->post(route('quotations.convert', $q), ['customer_po_ref' => 'PO-BNG', 'po_date' => '2026-09-16'])->assertSessionHasNoErrors();

        $po = PoCustomer::with('items')->firstOrFail();
        $this->assertCount(1, $po->items);
        $this->assertSame(50, (int) $po->payment_schedule[0]['percent']);
    }

    public function test_full_po_invoice_is_paid_in_terms_with_extra_charges(): void
    {
        $po = $this->po();
        $owner = $this->user('owner');
        $this->actingAs($owner)->get(route('invoices.create', $po))->assertOk()->assertSee('Seluruh PO');
        $this->post(route('invoices.store', $po), ['basis' => 'PO', 'invoice_date' => '2026-09-16'])->assertSessionHas('ok');

        $inv = Invoice::firstOrFail();
        $this->assertSame(74000000.0, (float) $inv->total_amount);
        // Tidak boleh ditagih dua kali.
        $this->post(route('invoices.store', $po), ['basis' => 'PO', 'invoice_date' => '2026-09-16'])->assertSessionHas('error');
        $this->assertSame(1, Invoice::count());

        foreach ([['DP 50%', 37000000, '2026-06-15'], ['Pelunasan 30%', 22200000, '2026-07-03'], ['Pelunasan 20%', 14800000, '2026-08-04']] as [$label, $amount, $date]) {
            $this->post(route('invoices.payment', $inv), ['amount' => $amount, 'label' => $label, 'paid_at' => $date])->assertSessionHas('ok');
        }
        $this->assertSame('PAID', $inv->fresh()->payment_status);
        $this->assertSame(3, $inv->payments()->count());

        $this->post(route('invoices.verify', $inv));
        $this->post(route('invoices.charges.store', $inv), ['charged_at' => '2026-08-04', 'description' => 'Pengiriman by air', 'charge_amount' => 7137500])->assertSessionHas('ok');
        $inv->refresh();
        $this->assertSame(7137500.0, $inv->remainingAmount());
        $this->assertSame('PARTIAL', $inv->payment_status);
        $this->assertNull($inv->verified_at);

        $this->get(route('invoices.show', $inv))->assertOk()->assertSee('Pengiriman by air');
        $this->get(route('invoices.pdf', $inv))->assertOk()->assertHeader('content-type', 'application/pdf');

        // Laporan memuat invoice seluruh PO; biaya tambahan tidak dihitung sebagai omzet barang.
        $rows = app(ReportingService::class)->profit('2026-09-01', '2026-09-30');
        $this->assertSame(74000000.0, (float) $rows->sum('omzet'));
        $this->assertSame(5000000.0, (float) app(ReportingService::class)->jis('2026-09-01', '2026-09-30')->sum('import_jis'));

        $charge = $inv->charges()->first();
        $this->delete(route('invoices.charges.destroy', [$inv, $charge]))->assertSessionHas('ok');
        $this->assertSame('PAID', $inv->fresh()->payment_status);
    }

    public function test_charge_cannot_be_removed_once_paid(): void
    {
        $po = $this->po();
        $this->actingAs($this->user('owner'))->post(route('invoices.store', $po), ['basis' => 'PO', 'invoice_date' => '2026-09-16']);
        $inv = Invoice::firstOrFail();
        $this->post(route('invoices.charges.store', $inv), ['charged_at' => '2026-09-16', 'description' => 'Ongkir', 'charge_amount' => 24000]);
        $this->post(route('invoices.payment', $inv), ['amount' => 74024000]);

        $this->delete(route('invoices.charges.destroy', [$inv, $inv->charges()->first()]))->assertSessionHas('error');
        $this->actingAs($this->user('sales'))->post(route('invoices.charges.store', $inv), [])->assertForbidden();
    }

    public function test_delivery_order_counts_cartons_and_extras_do_not_consume_po_quantity(): void
    {
        $this->assertSame([['qty' => 14976, 'per' => 288, 'cartons' => 52], ['qty' => 24, 'per' => 24, 'cartons' => 1]], Cartons::split(15000, 288));
        $this->assertSame(53, Cartons::count(15000, 288));

        $po = $this->po();
        $item = $po->items()->first();
        $this->actingAs($this->user('sales'))->post(route('delivery-orders.store', $po), [
            'delivery_date' => '2026-09-16', 'qty' => [$item->id => 10000], 'per' => [$item->id => 288], 'notes' => 'Container ke 2A',
            'extras' => [
                ['kind' => 'KOMPONEN', 'description' => 'Spoon', 'qty' => 90000, 'qty_per_carton' => 30000],
                ['kind' => 'REJECT', 'description' => 'Tube pengganti', 'qty' => 300, 'qty_per_carton' => 288],
            ],
        ])->assertSessionHasNoErrors();

        $do = DeliveryOrder::firstOrFail();
        $this->assertSame(10000, $item->fresh()->delivered_qty);
        $this->assertSame(2, $do->extras()->count());
        $this->get(route('delivery-orders.show', $do))->assertOk()->assertSee('Total koli')->assertSee('Container ke 2A');
        $this->get(route('delivery-orders.pdf', $do))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_replacements_ship_after_completion_and_wrong_invoice_can_be_removed(): void
    {
        $po = $this->po();
        $item = $po->items()->first();
        $this->actingAs($this->user('owner'));
        $this->post(route('delivery-orders.store', $po), ['delivery_date' => '2026-09-16', 'qty' => [$item->id => 10000]]);
        $this->assertSame('COMPLETED', $po->fresh()->status);
        $this->post(route('delivery-orders.store', $po), ['delivery_date' => '2026-09-17', 'extras' => [['kind' => 'REJECT', 'description' => 'Pengganti', 'qty' => 24]]])->assertSessionHas('ok');
        $this->assertSame(2, DeliveryOrder::count());

        $this->post(route('invoices.store', $po), ['basis' => 'PO', 'invoice_date' => '2026-09-16']);
        $inv = Invoice::firstOrFail();
        $this->post(route('invoices.payment', $inv), ['amount' => 1000]);
        $this->delete(route('invoices.destroy', $inv))->assertSessionHas('error');
        $inv->payments()->delete();
        Invoice::whereKey($inv->id)->update(['paid_amount' => 0]);
        $this->delete(route('invoices.destroy', $inv))->assertSessionHas('ok');
        $this->assertSame(0, Invoice::count());
    }

    public function test_expired_quotation_is_blocked_and_cancelled_po_frees_its_quotation(): void
    {
        $this->actingAs($this->user('owner'));
        $this->post(route('quotations.store'), $this->quote(['valid_until' => '2026-09-20']));
        $q = Quotation::firstOrFail();
        $this->post(route('quotations.send', $q));
        $this->travelTo('2026-09-25 09:00:00');
        $this->post(route('quotations.approve', $q))->assertSessionHas('error');

        $this->travelTo('2026-09-16 09:00:00');
        $this->post(route('quotations.approve', $q));
        $convert = ['customer_po_ref' => 'X', 'po_date' => '2026-09-16'];
        $this->post(route('quotations.convert', $q), $convert)->assertSessionHas('ok');
        $po = PoCustomer::firstOrFail();
        $this->assertSame('ABL, matte gold', $po->items()->first()->specification);
        $this->post(route('po-customers.cancel', $po))->assertSessionHas('ok');
        $this->post(route('quotations.convert', $q), $convert)->assertSessionHas('ok');
    }

    public function test_every_page_opens_for_every_role_without_errors_or_dead_links(): void
    {
        $owner = $this->user('owner');
        $this->actingAs($owner);
        $this->post(route('quotations.store'), $this->quote());
        $q = Quotation::firstOrFail();
        $this->post(route('quotations.send', $q));
        $this->post(route('quotations.approve', $q));
        $this->post(route('quotations.convert', $q), ['customer_po_ref' => 'X', 'po_date' => '2026-09-16']);
        $po = PoCustomer::firstOrFail();
        $item = $po->items()->first();
        $this->post(route('delivery-orders.store', $po), ['delivery_date' => '2026-09-16', 'qty' => [$item->id => 100]]);
        $this->post(route('invoices.store', $po), ['basis' => 'PO', 'invoice_date' => '2026-09-16']);

        $pages = ['dashboard', 'customers.index', 'suppliers.index', 'products.index', 'products.create', 'quotations.index', 'quotations.create',
            'po-customers.index', 'delivery-orders.index', 'invoices.index', 'po-suppliers.index', 'po-suppliers.create', 'users.index', 'users.create',
            'settings.edit', 'reports.profit', 'reports.jis', 'reports.zizah', 'reports.receivables', 'reports.payables', 'stock.index', 'activity.index', 'password.edit'];
        $supplier = \App\Models\Supplier::create(['code' => 'S1', 'name' => 'Pabrik', 'origin_type' => 'IMPORT', 'currency' => 'RMB', 'exchange_rate' => 2250]);
        $this->post(route('po-suppliers.store'), ['supplier_id' => $supplier->id, 'po_date' => '2026-09-16', 'exchange_rate' => 2250, 'items' => [['product_id' => $this->tube->id, 'qty' => 10, 'unit_cost' => 2]]]);
        $this->post(route('po-suppliers.order', 1));
        $urls = array_map(fn ($name) => route($name), $pages);
        array_push($urls, route('quotations.show', $q), route('po-customers.show', $po), route('delivery-orders.show', 1), route('delivery-orders.create', $po),
            route('invoices.show', 1), route('invoices.create', $po), route('po-suppliers.show', 1), route('customers.show', 1), route('stock.show', $this->tube), route('customers.edit', 1), route('products.edit', $this->tube));

        foreach (['owner', 'sales', 'purchasing', 'finance'] as $role) {
            $user = $this->user($role);
            foreach ($urls as $url) {
                $response = $this->actingAs($user)->get($url);
                $this->assertContains($response->getStatusCode(), [200, 403], "{$role} {$url}");
                if ($response->getStatusCode() !== 200) {
                    $this->assertNotSame('owner', $role, "Owner ditolak di {$url}");

                    continue;
                }
                preg_match_all('/<a [^>]*href="(http:\/\/[^"]+)"/', $response->getContent(), $links);
                foreach (array_unique($links[1]) as $link) {
                    $status = $this->actingAs($user)->get(html_entity_decode($link))->getStatusCode();
                    $this->assertContains($status, [200, 302], "{$role}: tautan {$link} di {$url} menghasilkan {$status}");
                }
            }
        }
    }

    public function test_product_photo_is_resized_and_appears_in_pdf(): void
    {
        Storage::fake('public');
        $this->actingAs($this->user('owner'))->post(route('products.store'), [
            'sku' => 'JAR-1', 'name' => 'Jar', 'origin_type' => 'LOKAL', 'unit' => 'pcs', 'moq' => 1, 'last_hpp' => 100,
            'image' => UploadedFile::fake()->image('jar.png', 2000, 1000),
        ])->assertSessionHasNoErrors();

        $path = Product::where('sku', 'JAR-1')->value('image_path');
        Storage::disk('public')->assertExists($path);
        $this->assertSame([800, 400], array_slice(getimagesizefromstring(Storage::disk('public')->get($path)), 0, 2));
    }

    public function test_only_owner_manages_users_and_cannot_lock_themself_out(): void
    {
        $owner = $this->user('owner');
        $this->actingAs($this->user('sales'))->get(route('users.index'))->assertForbidden();

        $this->actingAs($owner)->post(route('users.store'), ['name' => 'Wendra', 'email' => 'w@t.test', 'role' => 'sales', 'password' => 'rahasia-123', 'sales_code' => 'FL0002'])->assertSessionHas('ok');
        $new = User::where('email', 'w@t.test')->firstOrFail();
        $this->assertTrue($new->hasRole('sales'));

        $this->get(route('users.index'))->assertOk()->assertSee('FL0002');
        $this->get(route('users.edit', $new))->assertOk();
        $this->put(route('users.update', $new), ['name' => 'Wendra W', 'email' => 'w@t.test', 'role' => 'finance'])->assertSessionHas('ok');
        $this->assertTrue($new->fresh()->hasRole('finance'));

        $this->put(route('users.update', $owner), ['name' => 'o', 'email' => $owner->email, 'role' => 'sales'])->assertSessionHas('error');
        $this->delete(route('users.destroy', $owner))->assertSessionHas('error');
        $this->delete(route('users.destroy', $new))->assertSessionHas('ok');

        $this->get(route('customers.create'))->assertOk()->assertSee('A00117');
    }
}
