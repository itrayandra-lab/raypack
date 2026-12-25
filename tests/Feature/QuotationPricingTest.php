<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Setting;
use App\Models\User;
use App\Services\QuotationPricingService;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QuotationPricingTest extends TestCase
{
    private function customer(): Customer
    {
        return Customer::create(['code' => 'C001', 'name' => 'PT Maju', 'top_days' => 30, 'is_pkp' => false]);
    }

    private function product(string $origin, float $hpp = 1000): Product
    {
        return Product::create([
            'sku' => 'SKU-'.uniqid(), 'name' => "Botol {$origin}", 'origin_type' => $origin,
            'unit' => 'pcs', 'moq' => 1, 'last_hpp' => $hpp,
        ]);
    }

    private function quotation(Customer $customer, string $status, string $date, array $items): Quotation
    {
        $q = Quotation::create([
            'quote_number' => 'QT-'.uniqid(), 'customer_id' => $customer->id, 'quote_date' => $date,
            'revision_number' => 1, 'status' => $status,
        ]);
        foreach ($items as $row) {
            $q->items()->create($row);
        }

        return $q;
    }

    public function test_jis_follows_origin_and_selling_price_adds_up(): void
    {
        $service = app(QuotationPricingService::class);

        $lokal = $service->buildItem($this->product('LOKAL', 1000), 10, 200, 1);
        $impor = $service->buildItem($this->product('IMPORT', 1000), 10, 200, 1);

        $this->assertSame(300.0, $lokal['jis_amount']);
        $this->assertSame(1500.0, $lokal['selling_price']); // 1000 + 300 + 200
        $this->assertSame(500.0, $impor['jis_amount']);
        $this->assertSame(1700.0, $impor['selling_price']); // 1000 + 500 + 200
    }

    public function test_jis_uses_owner_setting_when_changed(): void
    {
        Setting::put('jis_lokal', 350);

        $item = app(QuotationPricingService::class)->buildItem($this->product('LOKAL'), 1, 0, 1);

        $this->assertSame(350.0, $item['jis_amount']);
    }

    public function test_second_quotation_shows_previous_price_from_sent_or_approved_only(): void
    {
        $customer = $this->customer();
        $product = $this->product('LOKAL');

        $old = $this->quotation($customer, 'SENT', '2026-11-01', [
            ['product_id' => $product->id, 'qty' => 5, 'hpp' => 1000, 'jis_amount' => 300, 'margin' => 100, 'selling_price' => 1400],
        ]);
        // DRAFT tidak boleh dipakai sebagai pembanding.
        $this->quotation($customer, 'DRAFT', '2026-11-20', [
            ['product_id' => $product->id, 'qty' => 5, 'hpp' => 1000, 'jis_amount' => 300, 'margin' => 999, 'selling_price' => 2299],
        ]);

        $item = app(QuotationPricingService::class)->buildItem($product, 5, 150, $customer->id);

        $this->assertEquals(1400, $item['previous_price']);
        $this->assertSame('2026-11-01', $item['previous_quote_date']->format('Y-m-d'));
        $this->assertSame('SENT', $old->status);
    }

    public function test_sales_cannot_approve_quotation_below_minimum_margin_but_owner_can(): void
    {
        Role::findOrCreate('owner', 'web');
        Role::findOrCreate('sales', 'web');
        $owner = User::create(['name' => 'Owner', 'email' => 'o@t.test', 'password' => 'x']);
        $owner->assignRole('owner');
        $sales = User::create(['name' => 'Sales', 'email' => 's@t.test', 'password' => 'x']);
        $sales->assignRole('sales');

        Setting::put('min_margin', 500);
        $customer = $this->customer();
        $product = $this->product('LOKAL');
        $q = $this->quotation($customer, 'SENT', '2026-12-01', [
            ['product_id' => $product->id, 'qty' => 1, 'hpp' => 1000, 'jis_amount' => 300, 'margin' => 100, 'selling_price' => 1400],
        ]);

        $this->actingAs($sales)->post(route('quotations.approve', $q))->assertSessionHas('error');
        $this->assertSame('SENT', $q->fresh()->status);

        $this->actingAs($owner)->post(route('quotations.approve', $q))->assertSessionHas('ok');
        $this->assertSame('APPROVED', $q->fresh()->status);
    }
}
