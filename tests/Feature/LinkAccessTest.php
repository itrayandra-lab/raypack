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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// Menjelajah seluruh aplikasi: setiap tautan dan form yang tampil ke suatu peran harus boleh dipakai peran itu,
// untuk hak akses bawaan, tanpa izin sama sekali, dan tiap izin satu per satu.
class LinkAccessTest extends TestCase
{
    private User $owner;

    private int $visited = 0;

    private int $forms = 0;

    private function makeUser(string $role): User
    {
        $user = User::create(['name' => ucfirst($role), 'email' => "{$role}@l.test", 'password' => 'rahasia-123']);
        $user->assignRole(Role::findByName($role, 'web'));

        return $user;
    }

    /** Data dalam semua keadaan: tiap dokumen berhenti di tahap yang berbeda. */
    private function seedEveryState(): void
    {
        $this->actingAs($this->owner);
        $customer = Customer::firstOrCreate(['code' => 'A1'], [ 'name' => 'Bening', 'top_days' => 7, 'is_pkp' => false]);
        $product = Product::firstOrCreate(['sku' => 'T40'], [ 'name' => 'Tube 40g', 'origin_type' => 'IMPORT', 'unit' => 'pcs', 'moq' => 1, 'last_hpp' => 5000]);
        $supplier = Supplier::firstOrCreate(['code' => 'S1'], [ 'name' => 'Pabrik', 'origin_type' => 'IMPORT', 'currency' => 'RMB', 'exchange_rate' => 2000]);
        $ok = fn ($response) => $response->assertSessionHasNoErrors()->assertSessionMissing('error');

        foreach (range(0, 8) as $stage) {
            $ok($this->post(route('quotations.store'), ['customer_id' => $customer->id, 'quote_date' => '2026-09-16',
                'items' => [['product_id' => $product->id, 'qty' => 100, 'margin' => 1000]]]));
            $quote = Quotation::latest('id')->first();
            if ($stage === 0) {
                continue;
            }
            $ok($this->post(route('quotations.send', $quote)));
            if ($stage === 1) {
                continue;
            }
            $ok($this->post(route('quotations.approve', $quote)));
            if ($stage === 2) {
                continue;
            }
            $ok($this->post(route('quotations.convert', $quote), ['customer_po_ref' => "PO-$stage", 'po_date' => '2026-09-16']));
            $po = PoCustomer::latest('id')->first();
            $item = $po->items()->first();
            if ($stage === 3) {
                continue;
            }
            $ok($this->post(route('po-suppliers.store'), ['supplier_id' => $supplier->id, 'po_customer_id' => $po->id, 'po_date' => '2026-09-16', 'exchange_rate' => 2000,
                'items' => [['product_id' => $product->id, 'po_customer_item_id' => $item->id, 'qty' => 100, 'unit_cost' => 2]]]));
            $buy = PoSupplier::latest('id')->first();
            if ($stage === 4) {
                continue;
            }
            $ok($this->post(route('po-suppliers.order', $buy)));
            if ($stage === 5) {
                continue;
            }
            $ok($this->post(route('po-suppliers.receive', $buy)));
            $ok($this->post(route('po-suppliers.pay', $buy), ['paid_at' => '2026-09-16', 'amount' => 50, 'exchange_rate' => 2000]));
            $ok($this->post(route('delivery-orders.store', $po), ['delivery_date' => '2026-09-16', 'qty' => [$item->id => 60]]));
            $do = DeliveryOrder::latest('id')->first();
            if ($stage === 6) {
                continue;
            }
            $ok($this->post(route('delivery-orders.status', $do), ['status' => 'SHIPPED']));
            $ok($this->post(route('delivery-orders.status', $do), ['status' => 'DELIVERED']));
            $ok($this->post(route('invoices.store', $po), ['basis' => 'PO', 'invoice_date' => '2026-09-16']));
            $invoice = Invoice::latest('id')->first();
            $ok($this->post(route('invoices.payment', $invoice), ['amount' => $stage === 7 ? 1000 : $invoice->total_amount]));
        }
    }

    /** @return list<string> daftar pelanggaran */
    private function crawl(User $user): array
    {
        $this->actingAs($user->fresh());
        $queue = [route('dashboard'), route('search', ['q' => 'e']), route('search', ['q' => '00'])];
        $seen = $bad = [];
        $formCount = 0;
        $allowed = function (string $method, string $url) use ($user): bool {
            $route = app('router')->getRoutes()->match(Request::create($url, $method));
            foreach ($route->gatherMiddleware() as $middleware) {
                if (is_string($middleware) && str_starts_with($middleware, 'can:') && ! $user->fresh()->can(substr($middleware, 4))) {
                    return false;
                }
            }

            return true;
        };

        while ($url = array_shift($queue)) {
            if (isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $response = $this->get($url);
            if ($response->status() !== 200) {
                $bad[] = $response->status().' '.$url;

                continue;
            }
            $html = $response->getContent();

            preg_match_all('#href="('.preg_quote(url('/'), '#').'[^"\#]*)"#', $html, $links);
            foreach (array_unique($links[1]) as $link) {
                $link = html_entity_decode($link);
                if (str_contains($link, '/build/') || str_contains($link, '/images/') || str_contains($link, '/storage/')) {
                    continue;
                }
                if (! $allowed('GET', $link)) {
                    $bad[] = "tautan terlarang $link di $url";
                } elseif (! preg_match('#/(pdf|attachment|export)(\?|$)#', $link) && ! str_contains($link, 'page=')) {
                    $queue[] = $link;
                }
            }

            preg_match_all('/<form[^>]*method="POST"[^>]*action="([^"]+)"[^>]*>(.*?)<\/form>/is', $html, $forms, PREG_SET_ORDER);
            foreach ($forms as [, $action, $body]) {
                $formCount++;
                preg_match('/name="_method" value="(\w+)"/', $body, $spoof);
                if (! str_ends_with($action, '/logout') && ! $allowed($spoof[1] ?? 'POST', $action)) {
                    $bad[] = "form terlarang $action di $url";
                }
            }
        }

        $this->visited = count($seen);
        $this->forms += $formCount;

        return $bad;
    }

    public function test_no_role_ever_sees_a_link_or_button_it_cannot_use(): void
    {
        $this->travelTo('2026-09-16 09:00:00');
        $this->owner = $this->makeUser('owner');
        $this->seedEveryState();

        $this->assertSame([], $this->crawl($this->owner), 'owner');
        // Pastikan penjelajah memang bekerja, bukan lulus karena tidak menemukan apa-apa.
        $this->assertGreaterThan(50, $this->visited, 'halaman yang dijelajah');
        $this->assertGreaterThan(30, $this->forms);
        $sales = $this->makeUser('sales');
        foreach (['purchasing', 'finance'] as $role) {
            $this->assertSame([], $this->crawl($this->makeUser($role)), $role);
        }
        $this->assertSame([], $this->crawl($sales), 'sales');

        $all = collect(config('access.groups'))->collapse();
        $role = Role::findByName('sales', 'web');
        $role->syncPermissions([]);
        $this->assertSame([], $this->crawl($sales), 'tanpa izin');
        foreach ($all as $name => $permission) {
            $role->syncPermissions([$name, ...($permission['needs'] ?? [])]);
            $this->assertSame([], $this->crawl($sales), "hanya $name");
        }
        $role->syncPermissions($all->keys()->all());
        $this->assertSame([], $this->crawl($sales), 'semua izin');
    }

    public function test_list_pages_do_not_run_more_queries_when_data_grows(): void
    {
        $this->travelTo('2026-09-16 09:00:00');
        $this->owner = $this->makeUser('owner');
        $routes = ['dashboard', 'customers.index', 'suppliers.index', 'products.index', 'stock.index', 'quotations.index', 'po-customers.index',
            'delivery-orders.index', 'invoices.index', 'po-suppliers.index', 'po-customers.pick', 'delivery-orders.pick', 'invoices.pick', 'stock.pick',
            'reports.profit', 'reports.jis', 'reports.zizah', 'reports.receivables', 'reports.payables', 'users.index', 'activity.index'];
        $count = function () use ($routes) {
            $result = [];
            foreach ($routes as $route) {
                DB::flushQueryLog();
                DB::enableQueryLog();
                $this->actingAs($this->owner->fresh())->get(route($route))->assertOk();
                $result[$route] = count(DB::getQueryLog());
                DB::disableQueryLog();
            }

            return $result;
        };

        $this->seedEveryState();
        $small = $count();
        $this->seedEveryState();
        $big = $count();

        $grew = [];
        foreach ($big as $route => $queries) {
            if ($queries > $small[$route] + 3) {
                $grew[$route] = $small[$route].' -> '.$queries;
            }
        }
        $this->assertSame([], $grew);
    }

    public function test_form_errors_are_indonesian_and_tab_icon_exists(): void
    {
        $this->actingAs($this->makeUser('owner'));
        $this->post(route('suppliers.store'), [])->assertSessionHasErrors('currency');
        $this->assertStringContainsString('mata uang', session('errors')->first('currency'));
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));
        $this->get(route('dashboard'))->assertSee('/images/favicon.png');
    }
}
