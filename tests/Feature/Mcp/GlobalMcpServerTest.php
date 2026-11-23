<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Global\InvoiceFinanceReports;
use App\Mcp\Global\PurchaseOrderFinanceReports;
use App\Mcp\Servers\GlobalMcpServer;
use App\Mcp\Tools\DeliveryNotesTool;
use App\Mcp\Tools\FormulasTool;
use App\Mcp\Tools\InvoicesTool;
use App\Mcp\Tools\ManagementPricesTool;
use App\Mcp\Tools\PurchaseOrdersTool;
use App\Mcp\Tools\SampleDeliveriesTool;
use App\Mcp\Tools\WhoAmITool;
use App\Models\CostingParameter;
use App\Models\Customer;
use App\Models\DeliveryNote;
use App\Models\DeliveryNoteItem;
use App\Models\DeliveryNoteSignoff;
use App\Models\Formula;
use App\Models\HppCalculation;
use App\Models\Invoice;
use App\Models\Price;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\SampleDelivery;
use App\Models\SampleDeliveryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Testing\Fluent\AssertableJson;
use Laravel\Mcp\Server\Tool;
use Laravel\Passport\Client;
use Laravel\Passport\Passport;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class GlobalMcpServerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_list_formulas_matches_formula_datatable_for_formula_search(): void
    {
        $user = User::findOrFail(1);
        $formula = Formula::where('status', 'release')->firstOrFail();

        $ajax = $this->formulaDatatable($user, [
            'search' => ['value' => $formula->formula_no],
            'status_filter' => 'release',
        ]);

        $payload = $this->toolPayload($user, FormulasTool::class, [
            'search' => $formula->formula_no,
            'status' => 'release',
            'per_page' => 10,
        ]);

        $this->assertSame(
            $this->formulaNumbersFromDatatable($ajax->json('data')),
            collect($payload['data'])->pluck('formula_no')->all()
        );

        $this->assertSame($ajax->json('recordsFiltered'), $payload['meta']['total']);
    }

    public function test_list_formulas_matches_formula_datatable_for_customer_and_innovation_search(): void
    {
        $user = User::findOrFail(1);
        $formula = Formula::with('customer')->where('status', 'release')->whereNotNull('customer_id')->firstOrFail();

        $customerAjax = $this->formulaDatatable($user, [
            'search' => ['value' => $formula->customer->nama_customer],
        ]);

        $customerPayload = $this->toolPayload($user, FormulasTool::class, [
            'search' => $formula->customer->nama_customer,
        ]);

        $this->assertSame($customerAjax->json('recordsFiltered'), $customerPayload['meta']['total']);

        $innovationAjax = $this->formulaDatatable($user, [
            'search' => ['value' => 'inovasi'],
        ]);

        $innovationPayload = $this->toolPayload($user, FormulasTool::class, [
            'search' => 'inovasi',
        ]);

        $this->assertSame($innovationAjax->json('recordsFiltered'), $innovationPayload['meta']['total']);
    }

    public function test_list_formulas_has_no_company_filter(): void
    {
        $user = User::findOrFail(1);

        $payload = $this->toolPayload($user, FormulasTool::class, [
            'per_page' => 1,
        ]);

        $expectedTotal = Formula::whereIn('status', ['draft', 'checking', 'release', 'update'])->count();

        $this->assertSame($expectedTotal, $payload['meta']['total']);
        $this->assertSame(['draft', 'checking', 'release', 'update'], $payload['meta']['allowed_statuses']);
    }

    public function test_release_only_user_cannot_list_or_open_draft_formula(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->givePermissionTo(['view formulas', 'view formulas release']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $draft = Formula::where('status', 'draft')->firstOrFail();
        $release = Formula::where('status', 'release')->firstOrFail();

        $payload = $this->toolPayload($user, FormulasTool::class, [
            'per_page' => 1,
        ]);

        $this->assertSame(['release'], $payload['meta']['allowed_statuses']);
        $this->assertSame(Formula::where('status', 'release')->count(), $payload['meta']['total']);
        $this->assertSame(['release'], collect($payload['data'])->pluck('status')->unique()->values()->all());

        GlobalMcpServer::actingAs($user)
            ->tool(FormulasTool::class, ['formula_id' => $draft->id])
            ->assertHasErrors(['Formula not found or not accessible.']);

        $detail = $this->toolPayload($user, FormulasTool::class, [
            'formula_id' => $release->id,
        ]);

        $this->assertSame($release->id, $detail['id']);
    }

    public function test_user_without_formula_permission_cannot_use_formula_tools(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        GlobalMcpServer::actingAs($user)
            ->tool(FormulasTool::class)
            ->assertNotRegistered();

        GlobalMcpServer::actingAs($user)
            ->tool(FormulasTool::class)
            ->assertNotRegistered();

        $payload = $this->toolPayload($user, WhoAmITool::class);

        $this->assertNull($payload['formula_access']);
        $this->assertSame([], $payload['allowed_formula_statuses']);
    }

    public function test_monitoring_permission_grants_formula_access_without_formula_module_permission(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->givePermissionTo('monitoring formulas');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $draft = Formula::where('status', 'draft')->firstOrFail();
        $expectedStatuses = ['draft', 'checking', 'release', 'update'];

        $payload = $this->toolPayload($user, FormulasTool::class, [
            'per_page' => 1,
        ]);

        $this->assertSame('monitoring', $payload['meta']['access_mode']);
        $this->assertSame($expectedStatuses, $payload['meta']['allowed_statuses']);
        $this->assertSame(Formula::whereIn('status', $expectedStatuses)->count(), $payload['meta']['total']);

        $detail = $this->toolPayload($user, FormulasTool::class, [
            'formula_id' => $draft->id,
        ]);

        $this->assertSame($draft->id, $detail['id']);

        $identity = $this->toolPayload($user, WhoAmITool::class);

        $this->assertSame('monitoring', $identity['formula_access']);
        $this->assertSame($expectedStatuses, $identity['allowed_formula_statuses']);
    }

    public function test_formulas_supports_sql_aggregates(): void
    {
        $user = User::findOrFail(1);
        $expectedTotal = Formula::whereIn('status', ['draft', 'checking', 'release', 'update'])->count();

        $total = $this->toolPayload($user, FormulasTool::class, [
            'group_by' => 'total',
        ]);

        $this->assertSame($expectedTotal, $total['meta']['total']);
        $this->assertSame('total', $total['meta']['group_by']);
        $this->assertSame([[
            'key' => 'total',
            'label' => 'Total',
            'count' => $expectedTotal,
        ]], $total['data']);

        $byMonth = $this->toolPayload($user, FormulasTool::class, [
            'group_by' => 'month',
        ]);

        $this->assertSame('month', $byMonth['meta']['group_by']);
        $this->assertLessThanOrEqual(25, count($byMonth['data']));
    }

    public function test_formulas_filters_by_product_brand_and_customer_names(): void
    {
        $user = User::findOrFail(1);
        $statuses = ['draft', 'checking', 'release', 'update'];
        $formula = Formula::with(['sampleRequest.brand', 'customer'])
            ->whereIn('status', $statuses)
            ->whereHas('sampleRequest.brand')
            ->whereHas('customer')
            ->firstOrFail();

        $productName = $formula->product_name;
        $brandName = $formula->sampleRequest->brand->brand_name;
        $customerName = $formula->customer->nama_customer;

        $expectedProduct = Formula::whereIn('status', $statuses)
            ->where('product_name', $productName)
            ->count();
        $expectedBrand = Formula::whereIn('status', $statuses)
            ->whereHas('sampleRequest.brand', fn ($brand) => $brand->where('brand_name', $brandName))
            ->count();
        $expectedCustomer = Formula::whereIn('status', $statuses)
            ->whereHas('customer', fn ($customer) => $customer->where('nama_customer', $customerName))
            ->count();

        $productPayload = $this->toolPayload($user, FormulasTool::class, [
            'product_name' => $productName,
            'name_match' => 'exact',
        ]);

        $this->assertSame($expectedProduct, $productPayload['meta']['total']);

        foreach ($productPayload['data'] as $row) {
            $this->assertSame($productName, $row['product_name']);
        }

        $prefixPayload = $this->toolPayload($user, FormulasTool::class, [
            'product_name' => mb_substr($productName, 0, 3),
            'name_match' => 'prefix',
        ]);

        $this->assertGreaterThanOrEqual(1, $prefixPayload['meta']['total']);

        $brandPayload = $this->toolPayload($user, FormulasTool::class, [
            'brand_name' => $brandName,
            'name_match' => 'exact',
        ]);

        $this->assertSame($expectedBrand, $brandPayload['meta']['total']);

        foreach ($brandPayload['data'] as $row) {
            $this->assertSame($brandName, $row['brand_name']);
        }

        $customerPayload = $this->toolPayload($user, FormulasTool::class, [
            'customer_name' => $customerName,
            'name_match' => 'exact',
        ]);

        $this->assertSame($expectedCustomer, $customerPayload['meta']['total']);

        foreach ($customerPayload['data'] as $row) {
            $this->assertSame($formula->customer->full_name, $row['customer_name']);
        }

        $countPayload = $this->toolPayload($user, FormulasTool::class, [
            'brand_name' => $brandName,
            'name_match' => 'exact',
            'group_by' => 'total',
        ]);

        $this->assertSame($expectedBrand, $countPayload['meta']['total']);
    }

    public function test_formulas_filters_by_sales_team_names_and_audit_fields(): void
    {
        $user = User::findOrFail(1);
        $statuses = ['draft', 'checking', 'release', 'update'];

        $salesName = 'MYKLON';
        $formulatorName = 'apt. IVANA AZIZATUN NADHIROH S.Farm';
        $operatorName = 'NOVI AMELIA';

        $salesFormula = Formula::whereIn('status', $statuses)
            ->whereHas('sales', fn ($sales) => $sales->where('nama', $salesName))
            ->with('sales')
            ->firstOrFail();
        $salesCode = $salesFormula->sales->code;

        $creatorName = Formula::whereIn('status', $statuses)
            ->whereHas('creator')
            ->with('creator')
            ->firstOrFail()
            ->creator->name;
        $updaterName = Formula::whereIn('status', $statuses)
            ->whereHas('updater')
            ->with('updater')
            ->firstOrFail()
            ->updater->name;

        $expected = [
            'sales_name' => Formula::whereIn('status', $statuses)
                ->whereHas('sales', fn ($sales) => $sales->where('nama', $salesName))
                ->count(),
            'sales_code' => Formula::whereIn('status', $statuses)
                ->whereHas('sales', fn ($sales) => $sales->where('code', 'like', $salesCode.'%'))
                ->count(),
            'formulator_name' => Formula::whereIn('status', $statuses)
                ->whereHas('formulator', fn ($employee) => $employee->where('name', $formulatorName))
                ->count(),
            'operator_name' => Formula::whereIn('status', $statuses)
                ->whereHas('operator', fn ($employee) => $employee->where('name', 'like', '%'.$operatorName.'%'))
                ->count(),
            'creator_name' => Formula::whereIn('status', $statuses)
                ->whereHas('creator', fn ($creator) => $creator->where('name', $creatorName))
                ->count(),
            'updater_name' => Formula::whereIn('status', $statuses)
                ->whereHas('updater', fn ($updater) => $updater->where('name', $updaterName))
                ->count(),
        ];

        foreach ($expected as $count) {
            $this->assertGreaterThan(0, $count);
        }

        $salesPayload = $this->toolPayload($user, FormulasTool::class, [
            'sales_name' => $salesName,
            'name_match' => 'exact',
        ]);

        $this->assertSame($expected['sales_name'], $salesPayload['meta']['total']);
        $this->assertSame($salesName, $salesPayload['meta']['filters']['sales_name']);
        $this->assertSame('exact', $salesPayload['meta']['filters']['name_match']);

        $codePayload = $this->toolPayload($user, FormulasTool::class, [
            'sales_code' => $salesCode,
            'name_match' => 'prefix',
        ]);

        $this->assertSame($expected['sales_code'], $codePayload['meta']['total']);
        $this->assertSame($salesCode, $codePayload['meta']['filters']['sales_code']);

        $formulatorPayload = $this->toolPayload($user, FormulasTool::class, [
            'formulator_name' => $formulatorName,
            'name_match' => 'exact',
        ]);

        $this->assertSame($expected['formulator_name'], $formulatorPayload['meta']['total']);

        foreach ($formulatorPayload['data'] as $row) {
            $this->assertSame($formulatorName, $row['formulator_name']);
        }

        $operatorPayload = $this->toolPayload($user, FormulasTool::class, [
            'operator_name' => $operatorName,
            'name_match' => 'contains',
        ]);

        $this->assertSame($expected['operator_name'], $operatorPayload['meta']['total']);

        foreach ($operatorPayload['data'] as $row) {
            $this->assertStringContainsString($operatorName, $row['operator_name'] ?? '');
        }

        $creatorCount = $this->toolPayload($user, FormulasTool::class, [
            'creator_name' => $creatorName,
            'name_match' => 'exact',
            'group_by' => 'total',
        ]);

        $this->assertSame($expected['creator_name'], $creatorCount['meta']['total']);
        $this->assertSame($creatorName, $creatorCount['meta']['filters']['creator_name']);

        $updaterCount = $this->toolPayload($user, FormulasTool::class, [
            'updater_name' => $updaterName,
            'name_match' => 'exact',
            'count_only' => true,
        ]);

        $this->assertSame($expected['updater_name'], $updaterCount['meta']['total']);
        $this->assertSame($updaterName, $updaterCount['meta']['filters']['updater_name']);
    }

    public function test_sample_deliveries_supports_header_item_detail_and_count(): void
    {
        $user = User::findOrFail(1);
        $delivery = SampleDelivery::with('items')->whereHas('items')->firstOrFail();
        $item = $delivery->items->firstOrFail();

        $list = $this->toolPayload($user, SampleDeliveriesTool::class, [
            'per_page' => 5,
        ]);

        $this->assertSame(SampleDelivery::count(), $list['meta']['total']);
        $this->assertSame('header', $list['meta']['section']);
        $this->assertSame('delivery', $list['meta']['access_mode']);

        $header = $this->toolPayload($user, SampleDeliveriesTool::class, [
            'sample_delivery_id' => $delivery->id,
        ]);

        $this->assertSame($delivery->id, $header['data']['id']);
        $this->assertSame($delivery->sj_no, $header['data']['sj_no']);
        $this->assertCount($delivery->items->count(), $header['data']['items']);
        $this->assertSame($delivery->items->count(), $header['data']['items_count']);

        $items = $this->toolPayload($user, SampleDeliveriesTool::class, [
            'section' => 'item',
            'sample_delivery_id' => $delivery->id,
            'per_page' => 5,
        ]);

        $this->assertSame($delivery->items->count(), $items['meta']['total']);
        $this->assertSame('item', $items['meta']['section']);

        foreach ($items['data'] as $row) {
            $this->assertSame($delivery->id, $row['delivery_id']);
        }

        $itemPayload = $this->toolPayload($user, SampleDeliveriesTool::class, [
            'sample_delivery_item_id' => $item->id,
        ]);

        $this->assertSame($item->id, $itemPayload['data']['id']);
        $this->assertSame('item', $itemPayload['meta']['section']);

        $expectedCount = SampleDeliveryItem::where('formula_id', $item->formula_id)->count();
        $count = $this->toolPayload($user, SampleDeliveriesTool::class, [
            'formula_id' => $item->formula_id,
            'group_by' => 'total',
        ]);

        $this->assertSame($expectedCount, $count['meta']['total']);
        $this->assertSame('item', $count['meta']['section']);
        $this->assertSame($item->formula_id, (int) $count['meta']['filters']['formula_id']);
    }

    public function test_management_prices_supports_all_four_sections(): void
    {
        $user = User::findOrFail(1);

        $prices = $this->toolPayload($user, ManagementPricesTool::class, [
            'per_page' => 5,
        ]);

        $this->assertSame(Price::count(), $prices['meta']['total']);
        $this->assertSame('price', $prices['meta']['section']);
        $this->assertArrayHasKey('currency_code', $prices['data'][0]);

        $price = Price::query()->firstOrFail();
        $priceDetail = $this->toolPayload($user, ManagementPricesTool::class, [
            'price_id' => $price->id,
        ]);

        $this->assertSame($price->id, $priceDetail['data']['id']);
        $this->assertSame('price', $priceDetail['meta']['section']);

        $hppCount = $this->toolPayload($user, ManagementPricesTool::class, [
            'section' => 'hpp',
            'group_by' => 'total',
        ]);

        $this->assertSame(HppCalculation::count(), $hppCount['meta']['total']);
        $this->assertSame('hpp', $hppCount['meta']['section']);

        $hpp = HppCalculation::firstOrFail();
        $hppDetail = $this->toolPayload($user, ManagementPricesTool::class, [
            'hpp_calculation_id' => $hpp->id,
        ]);

        $this->assertSame($hpp->id, $hppDetail['data']['id']);
        $this->assertArrayHasKey('items', $hppDetail['data']);
        $this->assertArrayHasKey('quotation_rows', $hppDetail['data']);
        $this->assertSame('hpp', $hppDetail['meta']['section']);

        $quotationCount = $this->toolPayload($user, ManagementPricesTool::class, [
            'section' => 'quotation',
            'count_only' => true,
        ]);

        $this->assertSame(Quotation::count(), $quotationCount['meta']['total']);
        $this->assertSame('quotation', $quotationCount['meta']['section']);

        $quotation = Quotation::firstOrFail();
        $quotationDetail = $this->toolPayload($user, ManagementPricesTool::class, [
            'quotation_id' => $quotation->id,
        ]);

        $this->assertSame($quotation->id, $quotationDetail['data']['id']);
        $this->assertArrayHasKey('notes', $quotationDetail['data']);
        $this->assertSame('quotation', $quotationDetail['meta']['section']);

        $parameterCount = $this->toolPayload($user, ManagementPricesTool::class, [
            'section' => 'parameter',
            'group_by' => 'total',
        ]);

        $this->assertSame(CostingParameter::count(), $parameterCount['meta']['total']);
        $this->assertSame('parameter', $parameterCount['meta']['section']);

        $parameter = CostingParameter::firstOrFail();
        $parameterDetail = $this->toolPayload($user, ManagementPricesTool::class, [
            'parameter_id' => $parameter->id,
        ]);

        $this->assertSame($parameter->id, $parameterDetail['data']['id']);
        $this->assertSame('parameter', $parameterDetail['meta']['section']);
    }

    public function test_mcp_http_endpoint_exposes_management_prices_and_hides_legacy_price_tools(): void
    {
        $user = User::findOrFail(1);
        Passport::actingAs($user, ['mcp:use']);

        $toolNames = [];
        $cursor = null;
        $id = 14;

        do {
            $params = ['per_page' => 50];

            if ($cursor !== null) {
                $params['cursor'] = $cursor;
            }

            $response = $this->postJson('/mcp', [
                'jsonrpc' => '2.0',
                'id' => $id++,
                'method' => 'tools/list',
                'params' => $params,
            ]);

            $response->assertOk();

            $toolNames = array_merge(
                $toolNames,
                collect($response->json('result.tools'))->pluck('name')->all()
            );

            $cursor = $response->json('result.nextCursor');
        } while (is_string($cursor));

        $this->assertContains('management_prices', $toolNames);
        $this->assertNotContains('list_prices', $toolNames);
        $this->assertNotContains('get_price', $toolNames);
    }

    public function test_purchase_orders_supports_header_item_detail_and_count(): void
    {
        $user = User::findOrFail(1);
        $order = PurchaseOrder::query()
            ->where('type', 'in')
            ->with('items')
            ->whereHas('items')
            ->firstOrFail();
        $item = $order->items->firstOrFail();

        $list = $this->toolPayload($user, PurchaseOrdersTool::class, [
            'per_page' => 5,
        ]);

        $this->assertSame(PurchaseOrder::query()->where('type', 'in')->count(), $list['meta']['total']);
        $this->assertSame('header', $list['meta']['section']);

        foreach ($list['data'] as $row) {
            $this->assertSame('in', $row['type']);
        }

        $header = $this->toolPayload($user, PurchaseOrdersTool::class, [
            'purchase_order_id' => $order->id,
        ]);

        $this->assertSame($order->id, $header['data']['id']);
        $this->assertSame($order->po_number, $header['data']['po_number']);
        $this->assertCount($order->items->count(), $header['data']['items']);
        $this->assertSame($order->items->count(), $header['data']['items_count']);
        $this->assertSame('header', $header['meta']['section']);

        $items = $this->toolPayload($user, PurchaseOrdersTool::class, [
            'section' => 'item',
            'purchase_orders_id' => $order->id,
            'per_page' => 5,
        ]);

        $this->assertSame($order->items->count(), $items['meta']['total']);
        $this->assertSame('item', $items['meta']['section']);

        foreach ($items['data'] as $row) {
            $this->assertSame($order->id, $row['purchase_orders_id']);
            $this->assertSame($order->po_number, $row['po_number']);
        }

        $itemPayload = $this->toolPayload($user, PurchaseOrdersTool::class, [
            'purchase_order_item_id' => $item->id,
        ]);

        $this->assertSame($item->id, $itemPayload['data']['id']);
        $this->assertSame('item', $itemPayload['meta']['section']);

        $expectedCount = PurchaseOrder::query()
            ->where('type', 'in')
            ->where('customer_id', $order->customer_id)
            ->count();
        $count = $this->toolPayload($user, PurchaseOrdersTool::class, [
            'customer_id' => $order->customer_id,
            'group_by' => 'total',
        ]);

        $this->assertSame($expectedCount, $count['meta']['total']);
        $this->assertSame('header', $count['meta']['section']);
        $this->assertSame($order->customer_id, (int) $count['meta']['filters']['customer_id']);
    }

    public function test_purchase_orders_finance_exposes_all_23_reports(): void
    {
        $user = User::findOrFail(1);

        foreach (PurchaseOrderFinanceReports::REPORTS as $report) {
            $payload = $this->toolPayload($user, PurchaseOrdersTool::class, [
                'section' => 'finance',
                'report' => $report,
                'per_page' => 3,
            ]);

            $this->assertSame('finance', $payload['meta']['section'], $report);
            $this->assertSame($report, $payload['meta']['report']);
            $this->assertArrayHasKey('data', $payload, $report);
        }

        $alias = $this->toolPayload($user, PurchaseOrdersTool::class, [
            'section' => 'finance',
            'report' => 'po_belum_invoice',
        ]);

        $this->assertSame('without_invoice', $alias['meta']['report']);

        $summary = $this->toolPayload($user, PurchaseOrdersTool::class, [
            'section' => 'finance',
            'report' => 'summary',
        ]);

        $this->assertSame(
            PurchaseOrder::query()->where('type', 'in')->count(),
            $summary['data'][0]['po_count']
        );
    }

    public function test_invoices_finance_exposes_all_20_reports(): void
    {
        $user = User::findOrFail(1);

        foreach (InvoiceFinanceReports::REPORTS as $report) {
            $payload = $this->toolPayload($user, InvoicesTool::class, [
                'section' => 'finance',
                'report' => $report,
                'per_page' => 3,
            ]);

            $this->assertSame('finance', $payload['meta']['section'], $report);
            $this->assertSame($report, $payload['meta']['report'], $report);
            $this->assertArrayHasKey('data', $payload, $report);
        }

        $alias = $this->toolPayload($user, InvoicesTool::class, [
            'section' => 'finance',
            'report' => 'sisa_tagihan',
        ]);

        $this->assertSame('outstanding', $alias['meta']['report']);

        $summary = $this->toolPayload($user, InvoicesTool::class, [
            'section' => 'finance',
            'report' => 'summary',
        ]);

        $expected = \App\Models\Invoice::query()
            ->where(function ($query): void {
                $query->where('type', 'FINAL')->orWhere(function ($query): void {
                    $query->where('type', 'PROFORMA')->whereNull('closed_at');
                });
            })
            ->count();

        $this->assertSame($expected, $summary['data'][0]['invoice_count']);
    }

    public function test_delivery_notes_unifies_header_item_and_signoff_sections(): void
    {
        $user = User::findOrFail(1);
        $customer = Customer::factory()->create();
        $sjNo = 'MCP-SJ-'.Str::upper(Str::random(8));

        $note = DeliveryNote::create([
            'sj_no' => $sjNo,
            'delivery_date' => '2026-11-20',
            'customer_id' => $customer->id,
            'status' => 'draft',
            'category_code' => 'FG',
        ]);

        $noteItem = DeliveryNoteItem::create([
            'delivery_note_id' => $note->id,
            'row_number' => 1,
            'item_type' => 'product',
            'nama_produk' => 'Produk MCP',
            'qty' => 2,
        ]);

        $noteSignoff = DeliveryNoteSignoff::create([
            'delivery_note_id' => $note->id,
            'role' => 'qc',
            'sign_status' => 'approved',
            'signed_name' => 'QA MCP',
        ]);

        $headerList = $this->toolPayload($user, DeliveryNotesTool::class, [
            'sj_no' => $sjNo,
            'per_page' => 3,
        ]);

        $this->assertSame('header', $headerList['meta']['section']);
        $this->assertSame($note->id, $headerList['data'][0]['id']);

        $header = $this->toolPayload($user, DeliveryNotesTool::class, ['delivery_note_id' => $note->id]);

        $this->assertSame($sjNo, $header['data']['sj_no']);
        $this->assertSame($note->id, $header['data']['delivery_note_id']);
        $this->assertCount(1, $header['data']['items']);
        $this->assertCount(1, $header['data']['signoffs']);

        $items = $this->toolPayload($user, DeliveryNotesTool::class, [
            'section' => 'item',
            'delivery_note_id' => $note->id,
        ]);

        $this->assertSame('item', $items['meta']['section']);
        $this->assertSame($noteItem->id, $items['data'][0]['id']);

        $itemDetail = $this->toolPayload($user, DeliveryNotesTool::class, [
            'delivery_note_item_id' => $noteItem->id,
        ]);

        $this->assertSame('item', $itemDetail['meta']['section']);
        $this->assertSame('Produk MCP', $itemDetail['data']['nama_produk']);

        $signoffs = $this->toolPayload($user, DeliveryNotesTool::class, [
            'sign_status' => 'approved',
            'delivery_note_id' => $note->id,
        ]);

        $this->assertSame('signoff', $signoffs['meta']['section']);
        $this->assertSame($noteSignoff->id, $signoffs['data'][0]['id']);

        $signoffDetail = $this->toolPayload($user, DeliveryNotesTool::class, [
            'delivery_note_signoff_id' => $noteSignoff->id,
        ]);

        $this->assertSame('signoff', $signoffDetail['meta']['section']);
        $this->assertTrue($signoffDetail['data']['is_approved']);

        $count = $this->toolPayload($user, DeliveryNotesTool::class, [
            'section' => 'item',
            'delivery_note_id' => $note->id,
            'group_by' => 'item_type',
        ]);

        $this->assertTrue($count['meta']['count_only']);
        $this->assertSame(1, $count['meta']['total']);
        $this->assertSame('item', $count['meta']['section']);

        $legacyCount = $this->toolPayload($user, DeliveryNotesTool::class, [
            'section' => 'item',
            'delivery_note_id' => $note->id,
            'count_by' => 'item_type',
        ]);

        $this->assertTrue($legacyCount['meta']['count_only']);
        $this->assertSame('item_type', $legacyCount['meta']['group_by']);
    }

    public function test_delivery_notes_tracking_finds_po_with_surat_jalan_but_unpaid_invoice(): void
    {
        $user = User::findOrFail(1);
        $customer = Customer::factory()->create();

        $makePo = function (string $type = 'in') use ($customer): PurchaseOrder {
            return PurchaseOrder::factory()->create([
                'type' => $type,
                'customer_id' => $customer->id,
                'po_category' => 31,
                'status_order_id' => 39,
                'grand_total' => 1000,
            ]);
        };

        $makeSj = function (PurchaseOrder $po, string $sjNo): DeliveryNote {
            return DeliveryNote::create([
                'sj_no' => $sjNo,
                'po_id' => $po->id,
                'po_date' => '2026-11-01',
                'delivery_date' => '2026-11-10',
                'customer_id' => $po->customer_id,
                'status' => 'received',
                'category_code' => 'FG',
            ]);
        };

        // PO sudah dikirim + invoice FINAL masih ada sisa tagihan.
        $unpaidPo = $makePo();
        $unpaidSj = $makeSj($unpaidPo, 'MCP-TRK-UNPAID-'.Str::upper(Str::random(6)));
        $unpaidInvoice = Invoice::create([
            'po_id' => $unpaidPo->id,
            'invoice_no' => 'INV-MCP-UNPAID-'.Str::upper(Str::random(6)),
            'type' => 'FINAL',
            'grand_total' => 1000,
            'total_paid' => 300,
            'unpaid_balance' => 700,
            'due_date' => '2026-12-10',
        ]);

        // PO sudah dikirim tapi belum ditagih.
        $noInvoicePo = $makePo();
        $makeSj($noInvoicePo, 'MCP-TRK-NOINV-'.Str::upper(Str::random(6)));

        // PO sudah dikirim + invoice lunas.
        $paidPo = $makePo();
        $makeSj($paidPo, 'MCP-TRK-PAID-'.Str::upper(Str::random(6)));
        Invoice::create([
            'po_id' => $paidPo->id,
            'invoice_no' => 'INV-MCP-PAID-'.Str::upper(Str::random(6)),
            'type' => 'FINAL',
            'grand_total' => 1000,
            'total_paid' => 1000,
            'unpaid_balance' => 0,
            'due_date' => '2026-12-10',
        ]);

        // PO type=out tidak boleh ikut walaupun punya SJ + invoice belum lunas.
        $outPo = $makePo('out');
        $makeSj($outPo, 'MCP-TRK-OUT-'.Str::upper(Str::random(6)));
        Invoice::create([
            'po_id' => $outPo->id,
            'invoice_no' => 'INV-MCP-OUT-'.Str::upper(Str::random(6)),
            'type' => 'FINAL',
            'grand_total' => 1000,
            'total_paid' => 0,
            'unpaid_balance' => 1000,
            'due_date' => '2026-12-10',
        ]);

        // Section tracking terdeteksi otomatis dari payment_status.
        $unpaid = $this->toolPayload($user, DeliveryNotesTool::class, [
            'payment_status' => 'belum_lunas',
            'po_id' => $unpaidPo->id,
        ]);

        $this->assertSame('tracking', $unpaid['meta']['section']);
        $this->assertSame('belum_lunas', $unpaid['meta']['payment_status_filter']);
        $this->assertCount(1, $unpaid['data']);

        foreach ([$noInvoicePo, $paidPo, $outPo] as $excludedPo) {
            $excluded = $this->toolPayload($user, DeliveryNotesTool::class, [
                'section' => 'tracking',
                'payment_status' => 'belum_lunas',
                'po_id' => $excludedPo->id,
            ]);

            $this->assertCount(0, $excluded['data']);
        }

        $row = $unpaid['data'][0];
        $this->assertSame('partial', $row['payment_status']);
        $this->assertSame('SEBAGIAN', $row['payment_status_label']);
        $this->assertEquals(700, $row['outstanding_amount']);
        $this->assertTrue($row['is_unpaid']);
        $this->assertSame(1, $row['delivery_note_count']);
        $this->assertSame($unpaidSj->sj_no, $row['delivery_notes'][0]['sj_no']);
        $this->assertSame($unpaidInvoice->invoice_no, $row['invoices'][0]['invoice_no']);

        // Filter status lain.
        $noInvoice = $this->toolPayload($user, DeliveryNotesTool::class, [
            'section' => 'tracking',
            'payment_status' => 'no_invoice',
            'po_id' => $noInvoicePo->id,
        ]);

        $this->assertCount(1, $noInvoice['data']);
        $this->assertSame('no_invoice', $noInvoice['data'][0]['payment_status']);
        $this->assertSame('BELUM DITAGIH', $noInvoice['data'][0]['payment_status_label']);
        $this->assertSame([], $noInvoice['data'][0]['invoices']);

        $paid = $this->toolPayload($user, DeliveryNotesTool::class, [
            'section' => 'tracking',
            'payment_status' => 'paid',
            'po_id' => $paidPo->id,
        ]);

        $this->assertCount(1, $paid['data']);
        $this->assertSame('LUNAS', $paid['data'][0]['payment_status_label']);
        $this->assertFalse($paid['data'][0]['is_unpaid']);

        $withoutInvoice = $this->toolPayload($user, DeliveryNotesTool::class, [
            'section' => 'tracking',
            'has_invoice' => false,
            'po_id' => $noInvoicePo->id,
        ]);

        $this->assertCount(1, $withoutInvoice['data']);

        // Agregat COUNT / GROUP BY.
        $count = $this->toolPayload($user, DeliveryNotesTool::class, [
            'section' => 'tracking',
            'count_only' => true,
            'payment_status' => 'belum_lunas',
            'po_id' => $unpaidPo->id,
        ]);

        $this->assertTrue($count['meta']['count_only']);
        $this->assertSame(1, $count['meta']['total']);

        $grouped = $this->toolPayload($user, DeliveryNotesTool::class, [
            'section' => 'tracking',
            'group_by' => 'status',
        ]);

        $this->assertTrue($grouped['meta']['count_only']);
        $this->assertSame('status', $grouped['meta']['group_by']);
        $this->assertNotEmpty($grouped['data']);
    }

    public function test_mcp_http_endpoint_exposes_delivery_notes_and_hides_legacy_tools(): void
    {
        $user = User::findOrFail(1);
        Passport::actingAs($user, ['mcp:use']);

        $toolNames = [];
        $cursor = null;
        $id = 40;
        $seenCursors = [];

        do {
            $params = ['per_page' => 50];

            if ($cursor !== null) {
                if (isset($seenCursors[$cursor])) {
                    break;
                }

                $seenCursors[$cursor] = true;
                $params['cursor'] = $cursor;
            }

            $response = $this->postJson('/mcp', [
                'jsonrpc' => '2.0',
                'id' => $id++,
                'method' => 'tools/list',
                'params' => $params,
            ]);

            $response->assertOk();

            $toolNames = array_merge(
                $toolNames,
                collect($response->json('result.tools'))->pluck('name')->all()
            );

            $cursor = $response->json('result.nextCursor');
        } while (is_string($cursor));

        $this->assertContains('delivery_notes', $toolNames);
        $this->assertNotContains('list_delivery_notes', $toolNames);
        $this->assertNotContains('get_delivery_note', $toolNames);
        $this->assertNotContains('list_delivery_note_items', $toolNames);
        $this->assertNotContains('list_delivery_note_signoffs', $toolNames);
    }

    public function test_mcp_http_endpoint_exposes_invoices_and_hides_legacy_invoice_tools(): void
    {
        $user = User::findOrFail(1);
        Passport::actingAs($user, ['mcp:use']);

        $toolNames = [];
        $cursor = null;
        $id = 30;
        $seenCursors = [];

        do {
            $params = ['per_page' => 50];

            if ($cursor !== null) {
                if (isset($seenCursors[$cursor])) {
                    break;
                }

                $seenCursors[$cursor] = true;
                $params['cursor'] = $cursor;
            }

            $response = $this->postJson('/mcp', [
                'jsonrpc' => '2.0',
                'id' => $id++,
                'method' => 'tools/list',
                'params' => $params,
            ]);

            $response->assertOk();

            $toolNames = array_merge(
                $toolNames,
                collect($response->json('result.tools'))->pluck('name')->all()
            );

            $cursor = $response->json('result.nextCursor');
        } while (is_string($cursor));

        $this->assertContains('invoices', $toolNames);
        $this->assertNotContains('list_invoices', $toolNames);
        $this->assertNotContains('get_invoice', $toolNames);
        $this->assertNotContains('list_invoice_items', $toolNames);
        $this->assertNotContains('get_invoice_item', $toolNames);
    }

    public function test_mcp_http_endpoint_exposes_purchase_orders_and_hides_legacy_po_tools(): void
    {
        $user = User::findOrFail(1);
        Passport::actingAs($user, ['mcp:use']);

        $toolNames = [];
        $cursor = null;
        $id = 15;

        do {
            $params = ['per_page' => 50];

            if ($cursor !== null) {
                $params['cursor'] = $cursor;
            }

            $response = $this->postJson('/mcp', [
                'jsonrpc' => '2.0',
                'id' => $id++,
                'method' => 'tools/list',
                'params' => $params,
            ]);

            $response->assertOk();

            $toolNames = array_merge(
                $toolNames,
                collect($response->json('result.tools'))->pluck('name')->all()
            );

            $cursor = $response->json('result.nextCursor');
        } while (is_string($cursor));

        $this->assertContains('purchase_orders', $toolNames);
        $this->assertNotContains('list_purchase_orders', $toolNames);
        $this->assertNotContains('get_purchase_order', $toolNames);
        $this->assertNotContains('list_purchase_order_items', $toolNames);
        $this->assertNotContains('get_purchase_order_item', $toolNames);
    }

    public function test_list_formulas_caps_page_size_and_pagination_window(): void
    {
        $user = User::findOrFail(1);

        $firstPage = $this->toolPayload($user, FormulasTool::class, [
            'per_page' => 100,
            'page' => 1,
        ]);

        $this->assertCount(25, $firstPage['data']);
        $this->assertSame(25, $firstPage['meta']['per_page']);
        $this->assertSame(['max_per_page' => 25, 'max_rows' => 250, 'max_page' => 10], $firstPage['meta']['limits']);
        $this->assertIsArray($firstPage['meta']['counts']);

        $lastPage = $this->toolPayload($user, FormulasTool::class, [
            'per_page' => 25,
            'page' => 10,
        ]);

        $this->assertCount(25, $lastPage['data']);
        $this->assertNull($lastPage['meta']['counts']);

        GlobalMcpServer::actingAs($user)
            ->tool(FormulasTool::class, ['per_page' => 25, 'page' => 11])
            ->assertHasErrors(['outside the allowed window']);
    }

    public function test_mcp_endpoint_returns_not_found_for_removed_rnd_route(): void
    {
        $this->postJson('/mcp/rnd', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
            'params' => [],
        ])->assertNotFound();
    }

    public function test_mcp_endpoint_rejects_unauthenticated_requests(): void
    {
        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
            'params' => [],
        ])->assertUnauthorized();
    }

    public function test_mcp_endpoint_returns_method_not_allowed_for_get_and_delete(): void
    {
        $this->getJson('/mcp')->assertStatus(405);
        $this->deleteJson('/mcp')->assertStatus(405);
    }

    public function test_mcp_protected_resource_metadata_uses_global_endpoint(): void
    {
        $this->getJson('/.well-known/oauth-protected-resource/mcp')
            ->assertOk()
            ->assertJsonPath('resource', url('/mcp'));
    }

    public function test_mcp_http_endpoint_exposes_formula_tools_for_oauth_user(): void
    {
        $user = User::findOrFail(1);
        Passport::actingAs($user, ['mcp:use']);

        $response = $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
            'params' => [],
        ]);

        $response->assertOk();

        $toolNames = collect($response->json('result.tools'))->pluck('name')->all();

        $this->assertContains('whoami', $toolNames);
        $this->assertContains('formulas', $toolNames);
        $this->assertNotContains('list_formulas', $toolNames);
        $this->assertNotContains('get_formula', $toolNames);
    }

    public function test_mcp_http_endpoint_exposes_formula_tools_for_user_with_formula_permissions(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->givePermissionTo(['view formulas', 'view formulas all status']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Passport::actingAs($user, ['mcp:use']);

        $response = $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
            'params' => [],
        ]);

        $response->assertOk();

        $toolNames = collect($response->json('result.tools'))->pluck('name')->all();

        $this->assertContains('formulas', $toolNames);
        $this->assertNotContains('list_formulas', $toolNames);
        $this->assertNotContains('get_formula', $toolNames);
    }

    public function test_mcp_http_endpoint_calls_whoami_tool(): void
    {
        $user = User::findOrFail(1);
        Passport::actingAs($user, ['mcp:use']);

        $response = $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/call',
            'params' => [
                'name' => 'whoami',
                'arguments' => [],
            ],
        ]);

        $response->assertOk();
        $this->assertSame($user->id, $response->json('result.structuredContent.id'));
        $this->assertSame($user->email, $response->json('result.structuredContent.email'));
    }

    public function test_mcp_http_endpoint_rejects_token_without_mcp_scope(): void
    {
        $user = User::findOrFail(1);
        Passport::actingAs($user, []);

        $response = $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
            'params' => [],
        ]);

        $response->assertForbidden();
    }

    public function test_mcp_tool_call_is_written_to_audit_log(): void
    {
        Log::spy();

        $user = User::findOrFail(1);
        Passport::actingAs($user, ['mcp:use']);

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 4,
            'method' => 'tools/call',
            'params' => [
                'name' => 'whoami',
                'arguments' => [],
            ],
        ])->assertOk();

        Log::shouldHaveReceived('info')->withArgs(function (string $message, array $context) use ($user): bool {
            return $message === 'MCP_AUDIT'
                && ($context['event'] ?? null) === 'mcp.request'
                && ($context['user_id'] ?? null) === $user->id
                && ($context['tools'][0] ?? null) === 'whoami'
                && ($context['status'] ?? null) === 200
                && ($context['response']['messages'][0]['id'] ?? null) === 4
                && ($context['response']['messages'][0]['structured_id'] ?? null) === $user->id
                && array_key_exists('db_queries', $context)
                && array_key_exists('db_time_ms', $context)
                && array_key_exists('duration_ms', $context)
                && array_key_exists('cpu_ms', $context)
                && array_key_exists('memory_peak_mb', $context);
        });
    }

    public function test_mcp_audit_flags_bulk_formula_requests(): void
    {
        Log::spy();

        $user = User::findOrFail(1);
        Passport::actingAs($user, ['mcp:use']);

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 5,
            'method' => 'tools/call',
            'params' => [
                'name' => 'formulas',
                'arguments' => [
                    'status' => 'all',
                    'per_page' => 100,
                ],
            ],
        ])->assertOk();

        Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context): bool {
            return $message === 'MCP_AUDIT'
                && ($context['event'] ?? null) === 'mcp.request'
                && ($context['tools'][0] ?? null) === 'formulas'
                && in_array('all_statuses', $context['flags'] ?? [], true)
                && in_array('max_page_size', $context['flags'] ?? [], true)
                && ($context['response']['messages'][0]['row_count'] ?? null) === 25
                && ($context['response']['messages'][0]['meta']['total'] ?? 0) > 0;
        });
    }

    public function test_unauthenticated_mcp_attempt_is_written_to_audit_log(): void
    {
        Log::spy();

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 6,
            'method' => 'tools/list',
            'params' => [],
        ])->assertUnauthorized();

        Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context): bool {
            return $message === 'MCP_AUDIT'
                && ($context['event'] ?? null) === 'mcp.request'
                && ($context['status'] ?? null) === 401
                && ($context['user_id'] ?? null) === null
                && in_array('auth_denied', $context['flags'] ?? [], true);
        });
    }

    public function test_mcp_denied_request_is_written_to_audit_log(): void
    {
        Log::spy();

        $user = User::findOrFail(1);
        Passport::actingAs($user, []);

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 7,
            'method' => 'tools/list',
            'params' => [],
        ])->assertForbidden();

        Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context): bool {
            return $message === 'MCP_AUDIT'
                && ($context['event'] ?? null) === 'mcp.request'
                && ($context['status'] ?? null) === 403
                && in_array('auth_denied', $context['flags'] ?? [], true);
        });
    }

    public function test_oauth_client_registration_is_written_to_audit_log(): void
    {
        Log::spy();

        $redirectUri = 'http://localhost:54321/oauth/callback';

        $response = $this->postJson('/oauth/register', [
            'client_name' => 'Audited OpenCode Client',
            'redirect_uris' => [$redirectUri],
        ])->assertCreated();

        $clientId = $response->json('client_id');

        Log::shouldHaveReceived('info')->withArgs(function (string $message, array $context) use ($clientId): bool {
            return $message === 'MCP_AUDIT'
                && ($context['event'] ?? null) === 'mcp.oauth_register'
                && ($context['status'] ?? null) === 201
                && ($context['registration']['response_client_id'] ?? null) === $clientId
                && ($context['registration']['client_name'] ?? null) === 'Audited OpenCode Client';
        });
    }

    public function test_dynamic_client_registration_supports_third_party_mcp_clients(): void
    {
        $redirectUri = 'http://localhost:54321/oauth/callback';

        $response = $this->postJson('/oauth/register', [
            'client_name' => 'OpenCode',
            'redirect_uris' => [$redirectUri],
        ]);

        $response->assertCreated()
            ->assertJsonPath('scope', 'mcp:use')
            ->assertJsonPath('token_endpoint_auth_method', 'none')
            ->assertJsonPath('redirect_uris', [$redirectUri]);

        $client = Client::findOrFail($response->json('client_id'));

        $this->assertSame('OpenCode', $client->name);
        $this->assertSame([$redirectUri], $client->redirect_uris);
        $this->assertContains('mcp:use', $client->scopes);

        $this->getJson('/.well-known/oauth-authorization-server')
            ->assertOk()
            ->assertJsonPath('registration_endpoint', route('mcp.oauth.register'));
    }

    public function test_full_oauth_pkce_flow_issues_token_that_can_call_mcp(): void
    {
        Log::spy();

        $user = User::findOrFail(1);
        $redirectUri = 'http://localhost/mcp/callback';
        $verifier = Str::random(64);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $state = Str::random(16);

        $registration = $this->postJson('/oauth/register', [
            'client_name' => 'OpenCode Test Client',
            'redirect_uris' => [$redirectUri],
        ])->assertCreated();

        $clientId = $registration->json('client_id');

        $authorize = $this->actingAs($user)->get(route('passport.authorizations.authorize', [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ]));

        $authorize->assertOk()->assertSee('Izinkan Aplikasi');

        preg_match('/name="auth_token" value="([^"]+)"/', $authorize->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);

        $sessionCookie = $authorize->getCookie(config('session.cookie'), decrypt: false);
        $this->assertNotNull($sessionCookie);

        $approve = $this->withUnencryptedCookie(config('session.cookie'), $sessionCookie->getValue())
            ->post('/oauth/authorize', [
                'client_id' => $clientId,
                'redirect_uri' => $redirectUri,
                'response_type' => 'code',
                'state' => $state,
                'auth_token' => $matches[1],
            ]);

        $approve->assertRedirect();

        parse_str((string) parse_url($approve->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame($state, $query['state'] ?? null);
        $this->assertArrayHasKey('code', $query);

        $token = $this->post('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'code' => $query['code'],
            'code_verifier' => $verifier,
        ]);

        $token->assertOk();
        $this->assertNotEmpty($token->json('access_token'));

        Log::shouldHaveReceived('info')->withArgs(function (string $message, array $context) use ($clientId, $user): bool {
            return $message === 'MCP_AUDIT'
                && ($context['event'] ?? null) === 'mcp.token_issued'
                && ($context['oauth_client_id'] ?? null) === $clientId
                && ($context['user_id'] ?? null) === (string) $user->id;
        });

        $mcp = $this->withHeader('Authorization', 'Bearer '.$token->json('access_token'))
            ->postJson('/mcp', [
                'jsonrpc' => '2.0',
                'id' => 3,
                'method' => 'tools/list',
                'params' => [],
            ]);

        $mcp->assertOk();

        $this->assertContains(
            'formulas',
            collect($mcp->json('result.tools'))->pluck('name')->all()
        );
    }

    public function test_get_formula_matches_formula_detail_data(): void
    {
        $user = User::findOrFail(1);
        $formula = Formula::with(['details.ingredientMaster', 'details.function', 'procedures'])
            ->where('status', 'release')
            ->whereHas('details')
            ->firstOrFail();

        $payload = $this->toolPayload($user, FormulasTool::class, [
            'formula_id' => $formula->id,
        ]);

        $this->assertSame($formula->formula_no, $payload['formula_no']);
        $this->assertSame($formula->details->count(), count($payload['details']));
        $this->assertSame($formula->procedures->count(), count($payload['procedures']));

        $expectedDetails = $formula->details->sortBy('phase')->values();

        foreach ($expectedDetails as $index => $detail) {
            $this->assertSame($detail->ingredientMaster?->name, $payload['details'][$index]['ingredient_name']);
            $this->assertSame($detail->function?->function_name, $payload['details'][$index]['function_name']);
        }
    }

    private function formulaDatatable(User $user, array $query = [])
    {
        $response = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('formulas.index', $query));

        $response->assertOk();

        return $response;
    }

    /**
     * @return array<int, string>
     */
    private function formulaNumbersFromDatatable(array $rows): array
    {
        return collect($rows)
            ->map(function (array $row): ?string {
                preg_match('/<strong>(.*?)<\/strong>/', $row['formula_no_link'] ?? '', $matches);

                return $matches[1] ?? null;
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  class-string<Tool>  $tool
     * @return array<string, mixed>
     */
    private function toolPayload(User $user, string $tool, array $arguments = []): array
    {
        $payload = [];

        GlobalMcpServer::actingAs($user)
            ->tool($tool, $arguments)
            ->assertOk()
            ->assertStructuredContent(function (AssertableJson $json) use (&$payload): void {
                $json->etc();
                $payload = $json->toArray();
            });

        return $payload;
    }
}
