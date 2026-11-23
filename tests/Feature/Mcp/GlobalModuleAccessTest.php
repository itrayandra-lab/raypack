<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\GlobalMcpServer;
use App\Mcp\Tools\GetFormulaSpecificationTool;
use App\Mcp\Tools\GetFormulationVerificationTool;
use App\Mcp\Tools\FormulasTool;
use App\Mcp\Tools\GetProcurementOrderTool;
use App\Mcp\Tools\GetProcedureTool;
use App\Mcp\Tools\DeliveryNotesTool;
use App\Mcp\Tools\GetStabilityHeaderTool;
use App\Mcp\Tools\InvoicesTool;
use App\Mcp\Tools\ListExpiredProductsTool;
use App\Mcp\Tools\ListFormulaSpecificationsTool;
use App\Mcp\Tools\ListFormulationVerificationsTool;
use App\Mcp\Tools\ListPendingFormulaRequestsTool;
use App\Mcp\Tools\ListProcurementOrderTool;
use App\Mcp\Tools\ListProceduresTool;
use App\Mcp\Tools\ListStabilityFilesTool;
use App\Mcp\Tools\ListStabilityHeadersTool;
use App\Mcp\Tools\ManagementPricesTool;
use App\Mcp\Tools\PurchaseOrdersTool;
use App\Mcp\Tools\SampleDeliveriesTool;
use App\Mcp\Tools\SampleRequestsTool;
use App\Mcp\Tools\WhoAmITool;
use App\Models\Bpom;
use App\Models\BpomProduct;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\FeedbackRevision;
use App\Models\Formula;
use App\Models\FormulaDetail;
use App\Models\FormulaSpecification;
use App\Models\ProductApproval;
use App\Models\ProductCategory;
use App\Models\ProcurementOrder;
use App\Models\ProductionItem;
use App\Models\PurchaseOrderItem;
use App\Models\SampleDelivery;
use App\Models\SampleDeliveryItem;
use App\Models\SampleRequest;
use App\Models\StabilityDetailFile;
use App\Models\StabilityHeader;
use App\Models\Supplier;
use App\Models\Uom;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Testing\Fluent\AssertableJson;
use Laravel\Mcp\Server\Tool;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class GlobalModuleAccessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_formula_specification_tools_are_registered_only_with_specification_permission(): void
    {
        $user = $this->userWithPermissions(['view formula specifications']);

        $this->assertModuleToolsNotRegistered($user, $this->moduleToolsExcept([
            ListFormulaSpecificationsTool::class,
            GetFormulaSpecificationTool::class,
        ]));

        $payload = $this->toolPayload($user, ListFormulaSpecificationsTool::class, [
            'per_page' => 5,
        ]);

        $this->assertSame(Formula::where('status', 'release')->count(), $payload['meta']['total']);
        $this->assertCount(5, $payload['data']);

        $specification = FormulaSpecification::whereHas('formula', function ($query) {
            $query->where('status', 'release');
        })->firstOrFail();

        $detail = $this->toolPayload($user, GetFormulaSpecificationTool::class, [
            'specification_id' => $specification->id,
        ]);

        $this->assertSame($specification->id, $detail['id']);
        $this->assertSame($specification->formula->formula_no, $detail['formula']['formula_no']);
    }

    public function test_user_with_another_module_permission_cannot_query_specifications(): void
    {
        $user = $this->userWithPermissions(['view procedures']);

        $this->assertModuleToolsNotRegistered($user, [
            ListFormulaSpecificationsTool::class,
            GetFormulaSpecificationTool::class,
        ]);

        $procedures = $this->toolPayload($user, ListProceduresTool::class, [
            'per_page' => 1,
        ]);

        $this->assertGreaterThan(0, $procedures['meta']['total']);
    }

    public function test_get_formula_redacts_procedures_without_procedure_permission(): void
    {
        $formula = Formula::whereHas('procedures')->firstOrFail();

        $formulaUser = $this->userWithPermissions(['view formulas', 'view formulas all status']);

        $withoutProcedures = $this->toolPayload($formulaUser, FormulasTool::class, [
            'formula_id' => $formula->id,
        ]);

        $this->assertTrue($withoutProcedures['procedures_restricted']);
        $this->assertNull($withoutProcedures['procedures']);

        $proceduresUser = $this->userWithPermissions([
            'view formulas',
            'view formulas all status',
            'view procedures',
        ]);

        $withProcedures = $this->toolPayload($proceduresUser, FormulasTool::class, [
            'formula_id' => $formula->id,
        ]);

        $this->assertFalse($withProcedures['procedures_restricted']);
        $this->assertCount($formula->procedures()->count(), $withProcedures['procedures']);
    }

    public function test_formulas_detail_section_requires_specification_permission(): void
    {
        $specificationUser = $this->userWithPermissions(['view formula specifications']);
        $detail = FormulaDetail::whereHas('formula')->firstOrFail();

        $list = $this->toolPayload($specificationUser, FormulasTool::class, [
            'section' => 'detail',
            'per_page' => 5,
        ]);

        $this->assertSame(FormulaDetail::count(), $list['meta']['total']);
        $this->assertCount(5, $list['data']);

        $show = $this->toolPayload($specificationUser, FormulasTool::class, [
            'formula_detail_id' => $detail->id,
        ]);

        $this->assertSame($detail->id, $show['data']['id']);
        $this->assertSame($detail->formula_id, $show['data']['formula_id']);

        $formulaUser = $this->userWithPermissions(['view formulas', 'view formulas all status']);

        GlobalMcpServer::actingAs($formulaUser)
            ->tool(FormulasTool::class, ['section' => 'detail'])
            ->assertHasErrors(['You do not have permission to view formula details.']);
    }

    public function test_module_tools_are_hidden_without_module_permissions(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->assertModuleToolsNotRegistered($user, $this->moduleToolsExcept([]));

        $identity = $this->toolPayload($user, WhoAmITool::class);

        $this->assertFalse($identity['module_access']['formula_specifications']);
        $this->assertFalse($identity['module_access']['procedures']);
        $this->assertFalse($identity['module_access']['formulation_verification']);
        $this->assertFalse($identity['module_access']['expired_products']);
        $this->assertFalse($identity['module_access']['stability']);
        $this->assertFalse($identity['module_access']['pending_formula_requests']);
        $this->assertNull($identity['module_access']['sample_requests']);
        $this->assertFalse($identity['module_access']['sample_deliveries']);
        $this->assertFalse($identity['module_access']['hpp_calculations']);
        $this->assertFalse($identity['module_access']['quotations']);
        $this->assertFalse($identity['module_access']['costing_parameters']);
    }

    public function test_procedure_tools_list_formulas_with_procedures(): void
    {
        $user = $this->userWithPermissions(['view procedures']);

        $expectedTotal = Formula::whereHas('procedures')->count();

        $payload = $this->toolPayload($user, ListProceduresTool::class, [
            'per_page' => 5,
        ]);

        $this->assertSame($expectedTotal, $payload['meta']['total']);
        $this->assertCount(5, $payload['data']);

        $first = $payload['data'][0];

        $this->assertGreaterThan(0, $first['procedure_count']);

        $detail = $this->toolPayload($user, GetProcedureTool::class, [
            'formula_id' => $first['formula_id'],
        ]);

        $this->assertSame($first['procedure_count'], $detail['procedure_count']);
        $this->assertCount($first['procedure_count'], $detail['procedures']);
    }

    public function test_formulation_verification_tools_only_list_fg_items(): void
    {
        $user = $this->userWithPermissions(['view formulation verification']);

        $expectedTotal = PurchaseOrderItem::whereHas('purchaseOrder', function ($query) {
            $query->whereHas('category', fn ($category) => $category->where('code', 'FG'))
                ->whereHas('statusOrder', fn ($statusOrder) => $statusOrder->where('code', '!=', 'DRAFT_PO'));
        })->count();

        $payload = $this->toolPayload($user, ListFormulationVerificationsTool::class, [
            'per_page' => 5,
        ]);

        $this->assertSame($expectedTotal, $payload['meta']['total']);
        $this->assertCount(5, $payload['data']);

        $first = $payload['data'][0];

        $detail = $this->toolPayload($user, GetFormulationVerificationTool::class, [
            'item_id' => $first['id'],
        ]);

        $this->assertSame($first['id'], $detail['id']);
        $this->assertSame($first['po_number'], $detail['po_number']);
        $this->assertSame($first['status_verif'], $detail['status_verif']);
        $this->assertIsArray($detail['verification_logs']);
    }

    public function test_expired_product_tool_filters_batches_without_expired_date(): void
    {
        $user = $this->userWithPermissions(['view rnd expired products']);

        $expectedTotal = ProductionItem::whereNull('expired_date')->count();

        $payload = $this->toolPayload($user, ListExpiredProductsTool::class, [
            'filter' => 'belum',
            'per_page' => 5,
        ]);

        $this->assertSame($expectedTotal, $payload['meta']['total']);
        $this->assertCount(5, $payload['data']);
        $this->assertSame([false], collect($payload['data'])->pluck('expired_filled')->unique()->values()->all());
    }

    public function test_stability_tools_return_header_and_observation_details(): void
    {
        $user = $this->userWithPermissions(['view stability']);

        $expectedTotal = StabilityHeader::count();

        $payload = $this->toolPayload($user, ListStabilityHeadersTool::class, [
            'per_page' => 5,
        ]);

        $this->assertSame($expectedTotal, $payload['meta']['total']);
        $this->assertCount(5, $payload['data']);

        $first = $payload['data'][0];

        $detail = $this->toolPayload($user, GetStabilityHeaderTool::class, [
            'stability_id' => $first['id'],
        ]);

        $this->assertSame($first['id'], $detail['id']);
        $this->assertSame($first['details_count'], $detail['details_count']);
        $this->assertCount($first['details_count'], $detail['details']);
        $this->assertSame($first['files_count'], $detail['files_count']);
        $this->assertCount($first['files_count'], $detail['files']);
        $this->assertIsArray($detail['weeks']);
        $this->assertIsArray($detail['share_links']);
        $this->assertIsArray($detail['signoffs']);
    }

    public function test_stability_detail_exposes_attachments_weeks_and_redacts_share_tokens(): void
    {
        $user = $this->userWithPermissions(['view stability']);
        $header = StabilityHeader::whereHas('details', fn ($query) => $query->whereNotNull('point_type_weeks'))->firstOrFail();
        $detail = $header->details()->whereNotNull('point_type_weeks')->firstOrFail();
        $shareToken = (string) Str::uuid();

        $file = StabilityDetailFile::create([
            'stability_header_id' => $header->id,
            'point_type' => $detail->point_type,
            'actual_date' => $detail->actual_date,
            'point_type_weeks' => $detail->point_type_weeks,
            'week' => $detail->week,
            'file_path' => 'stability/test/mcp-photo.jpg',
            'file_name' => 'mcp-photo.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 1234,
            'order' => 99,
            'print_visible' => true,
            'meta' => [
                'source' => 'google_drive',
                'source_url' => 'https://drive.example.test/mcp-photo.jpg',
            ],
        ]);

        StabilityDetailFile::create([
            'stability_header_id' => $header->id,
            'point_type' => $detail->point_type,
            'actual_date' => $detail->actual_date,
            'point_type_weeks' => $detail->point_type_weeks,
            'week' => $detail->week,
            'share_token' => $shareToken,
            'file_path' => null,
            'order' => 0,
        ]);

        $payload = $this->toolPayload($user, GetStabilityHeaderTool::class, [
            'stability_id' => $header->id,
        ]);

        $filePayload = collect($payload['files'])->firstWhere('id', $file->id);
        $weekPayload = collect($payload['weeks'])->firstWhere('point_type_weeks', $detail->point_type_weeks);

        $this->assertNotNull($filePayload);
        $this->assertTrue($filePayload['is_image']);
        $this->assertSame('google_drive', $filePayload['source']);
        $this->assertSame('https://drive.example.test/mcp-photo.jpg', $filePayload['source_url']);
        $this->assertStringContainsString('stability/test/mcp-photo.jpg', $filePayload['url']);
        $this->assertNotNull($weekPayload);
        $this->assertContains($file->id, $weekPayload['file_ids']);
        $this->assertTrue($weekPayload['has_share_link']);
        $this->assertNotNull(collect($payload['share_links'])->firstWhere('point_type_weeks', $detail->point_type_weeks));
        $this->assertStringNotContainsString($shareToken, json_encode($payload));
    }

    public function test_list_stability_files_returns_attachments_and_applies_filters(): void
    {
        $user = $this->userWithPermissions(['view stability']);
        $header = StabilityHeader::whereHas('details', fn ($query) => $query->whereNotNull('point_type_weeks'))->firstOrFail();
        $detail = $header->details()->whereNotNull('point_type_weeks')->firstOrFail();

        $file = StabilityDetailFile::create([
            'stability_header_id' => $header->id,
            'point_type' => $detail->point_type,
            'actual_date' => $detail->actual_date,
            'point_type_weeks' => $detail->point_type_weeks,
            'week' => $detail->week,
            'file_path' => 'stability/test/mcp-list-photo.png',
            'file_name' => 'mcp-list-photo.png',
            'mime_type' => 'image/png',
            'size' => 4321,
            'order' => 100,
            'print_visible' => true,
        ]);

        $payload = $this->toolPayload($user, ListStabilityFilesTool::class, [
            'stability_id' => $header->id,
            'point_type_weeks' => $detail->point_type_weeks,
            'is_image' => true,
            'per_page' => 25,
        ]);

        $this->assertGreaterThanOrEqual(1, $payload['meta']['total']);
        $this->assertSame($header->id, $payload['meta']['filters']['stability_id']);
        $this->assertSame($detail->point_type_weeks, $payload['meta']['filters']['point_type_weeks']);
        $this->assertTrue($payload['meta']['filters']['is_image']);

        $filePayload = collect($payload['data'])->firstWhere('id', $file->id);

        $this->assertNotNull($filePayload);
        $this->assertSame($header->id, $filePayload['stability_header_id']);
        $this->assertSame($header->data_no, $filePayload['data_no']);
        $this->assertStringContainsString('stability/test/mcp-list-photo.png', $filePayload['url']);

        $withoutPermission = User::factory()->create(['is_active' => true]);

        GlobalMcpServer::actingAs($withoutPermission)
            ->tool(ListStabilityFilesTool::class)
            ->assertNotRegistered();
    }

    public function test_pending_formula_requests_are_limited_to_user_company_codes_and_rnd_prefix(): void
    {
        $user = $this->userWithPermissions(['view pending requests']);
        $company = Company::where('code', 'LCA')->firstOrFail();
        $user->companies()->attach($company->id);

        $expectedTotal = SampleRequest::where('status', 'release')
            ->whereDoesntHave('formulas')
            ->where(function ($query) {
                $query->whereRaw('LEFT(no_request, 3) = ?', ['LCA'])
                    ->orWhereRaw('LEFT(no_request, 3) = ?', ['RND']);
            })
            ->count();

        $payload = $this->toolPayload($user, ListPendingFormulaRequestsTool::class, [
            'per_page' => 5,
        ]);

        $this->assertSame($expectedTotal, $payload['meta']['total']);
        $this->assertCount(5, $payload['data']);

        foreach ($payload['data'] as $request) {
            $this->assertContains(substr($request['no_request'], 0, 3), ['LCA', 'RND']);
        }
    }

    public function test_marketing_sample_request_tools_apply_marketing_company_scope(): void
    {
        $user = $this->userWithPermissions(['view marketing sample requests']);
        $company = Company::where('code', 'LCA')->firstOrFail();
        $user->companies()->attach($company->id);

        $expectedTotal = SampleRequest::whereRaw('LEFT(no_request, 3) = ?', ['LCA'])->count();

        $payload = $this->toolPayload($user, SampleRequestsTool::class, [
            'per_page' => 5,
        ]);

        $this->assertSame('marketing', $payload['meta']['filters']['mode']);
        $this->assertSame($expectedTotal, $payload['meta']['total']);
        $this->assertCount(5, $payload['data']);

        foreach ($payload['data'] as $request) {
            $this->assertSame('LCA', substr($request['no_request'], 0, 3));
        }

        $detail = $this->toolPayload($user, SampleRequestsTool::class, [
            'sample_request_id' => $payload['data'][0]['id'],
        ]);

        $this->assertSame($payload['data'][0]['id'], $detail['id']);
        $this->assertSame($payload['data'][0]['no_request'], $detail['no_request']);
    }

    public function test_sample_request_detail_exposes_color_reference_and_packaging_relations(): void
    {
        $user = $this->userWithPermissions(['view marketing sample requests']);
        $company = Company::where('code', 'LCA')->firstOrFail();
        $user->companies()->attach($company->id);

        $sampleRequest = SampleRequest::create([
            'no_request' => 'LCA2601-S9998',
            'customer_id' => Customer::firstOrFail()->id,
            'category_id' => ProductCategory::firstOrFail()->id,
            'product_name' => 'MCP color attachment test',
            'type_request' => 'New Product',
            'product_purpose' => 'MCP color attachment test',
            'status' => 'release',
            'color_reference_file' => 'sample_request/color/mcp-color.png',
            'created_by' => $user->id,
        ]);

        $payload = $this->toolPayload($user, SampleRequestsTool::class, [
            'sample_request_id' => $sampleRequest->id,
        ]);

        $this->assertSame('sample_request/color/mcp-color.png', $payload['color_reference_file']);
        $this->assertStringContainsString('sample_request/color/mcp-color.png', $payload['color_reference_url']);
        $this->assertIsArray($payload['primary_packaging']);
        $this->assertIsArray($payload['secondary_packaging']);
    }

    public function test_rnd_sample_request_scope_hides_new_requests_from_non_rnd_creators(): void
    {
        $user = $this->userWithPermissions(['view rnd sample requests']);
        $company = Company::where('code', 'LCA')->firstOrFail();
        $user->companies()->attach($company->id);

        $hiddenRequest = SampleRequest::create([
            'no_request' => 'LCA2601-S9999',
            'customer_id' => Customer::firstOrFail()->id,
            'category_id' => ProductCategory::firstOrFail()->id,
            'product_name' => 'MCP visibility test',
            'type_request' => 'New Product',
            'product_purpose' => 'MCP visibility test',
            'status' => 'new',
            'created_by' => $user->id,
        ]);

        $expectedTotal = SampleRequest::where(function ($query) {
            $query->whereRaw('LEFT(no_request, 3) = ?', ['LCA'])
                ->orWhereRaw('LEFT(no_request, 3) = ?', ['RND']);
        })->where('status', '!=', 'new')->count();

        $payload = $this->toolPayload($user, SampleRequestsTool::class, [
            'per_page' => 5,
        ]);

        $this->assertSame('rnd', $payload['meta']['filters']['mode']);
        $this->assertSame($expectedTotal, $payload['meta']['total']);
        $this->assertNull(collect($payload['data'])->firstWhere('no_request', $hiddenRequest->no_request));

        $newOnly = $this->toolPayload($user, SampleRequestsTool::class, [
            'status_filter' => 'new',
            'per_page' => 5,
        ]);

        $this->assertSame(0, $newOnly['meta']['total']);
        $this->assertSame([], $newOnly['data']);

        GlobalMcpServer::actingAs($user)
            ->tool(SampleRequestsTool::class, ['sample_request_id' => $hiddenRequest->id])
            ->assertHasErrors(['Sample request not found.']);
    }

    public function test_monitoring_permission_grants_sample_request_access(): void
    {
        $user = $this->userWithPermissions(['monitoring all sample requests']);
        $company = Company::where('code', 'LCA')->firstOrFail();
        $user->companies()->attach($company->id);

        $expectedTotal = SampleRequest::whereRaw('LEFT(no_request, 3) = ?', ['LCA'])->count();

        $payload = $this->toolPayload($user, SampleRequestsTool::class, [
            'per_page' => 5,
        ]);

        $this->assertSame('monitoring', $payload['meta']['filters']['mode']);
        $this->assertSame($expectedTotal, $payload['meta']['total']);
    }

    public function test_sample_requests_tool_filters_by_creator_product_category_status_and_date(): void
    {
        $user = $this->userWithPermissions(['monitoring all sample requests']);
        $creator = User::factory()->create(['name' => 'Raisha MCP', 'is_active' => true]);
        $otherCreator = User::factory()->create(['name' => 'Other MCP', 'is_active' => true]);
        $customer = Customer::firstOrFail();
        $serum = ProductCategory::create(['category_name' => 'MCP Serum', 'code_cat' => 'MCP-SERUM']);
        $toner = ProductCategory::create(['category_name' => 'MCP Toner', 'code_cat' => 'MCP-TONER']);
        $cream = ProductCategory::create(['category_name' => 'MCP Cream', 'code_cat' => 'MCP-CREAM']);

        $this->createSampleRequestForCount('TST2601-S9101', 'Alpha Serum', $serum->id, $customer->id, 'pending', $creator->id, '2026-01-10 10:00:00');
        $this->createSampleRequestForCount('TST2601-S9102', 'Alpha Toner', $toner->id, $customer->id, 'pending', $creator->id, '2026-01-20 10:00:00');
        $this->createSampleRequestForCount('TST2602-S9103', 'Beta Cream', $cream->id, $customer->id, 'release', $otherCreator->id, '2026-02-05 10:00:00');
        $this->createSampleRequestForCount('TST2512-S9104', 'Alpha Serum', $serum->id, $customer->id, 'pending', $creator->id, '2025-12-05 10:00:00');

        $pendingByRaisha = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_prefix' => 'TST',
            'status_filter' => 'pending',
            'creator' => 'Raisha',
            'year' => 2026,
        ]);

        $this->assertSame(2, $pendingByRaisha['meta']['total']);
        $this->assertCount(2, $pendingByRaisha['data']);
        $this->assertSame('pending', $pendingByRaisha['meta']['filters']['status_filter']);
        $this->assertSame('Raisha', $pendingByRaisha['meta']['filters']['creator']);

        $alpha2026 = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_prefix' => 'TST',
            'product' => 'Alpha',
            'year' => 2026,
        ]);

        $this->assertSame(2, $alpha2026['meta']['total']);

        $serum2026 = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_prefix' => 'TST',
            'category' => 'MCP Serum',
            'year' => 2026,
        ]);

        $this->assertSame(1, $serum2026['meta']['total']);

        $january = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_prefix' => 'TST',
            'date_from' => '2026-01-01',
            'date_to' => '2026-01-31',
        ]);

        $this->assertSame(2, $january['meta']['total']);

        $february = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_prefix' => 'TST',
            'year' => 2026,
            'month' => 2,
        ]);

        $this->assertSame(1, $february['meta']['total']);

        $fieldFilter = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_prefix' => 'TST',
            'field' => 'product_name',
            'value' => 'Beta',
            'field_match' => 'prefix',
        ]);

        $this->assertSame(1, $fieldFilter['meta']['total']);
    }

    public function test_sample_requests_tool_groups_counts_and_builds_monthly_chart(): void
    {
        $user = $this->userWithPermissions(['monitoring all sample requests']);
        $creator = User::factory()->create(['name' => 'Raisha MCP', 'is_active' => true]);
        $otherCreator = User::factory()->create(['name' => 'Other MCP', 'is_active' => true]);
        $customer = Customer::firstOrFail();
        $serum = ProductCategory::create(['category_name' => 'MCP Serum', 'code_cat' => 'MCP-SERUM']);
        $toner = ProductCategory::create(['category_name' => 'MCP Toner', 'code_cat' => 'MCP-TONER']);
        $cream = ProductCategory::create(['category_name' => 'MCP Cream', 'code_cat' => 'MCP-CREAM']);

        $this->createSampleRequestForCount('TST2601-S9201', 'Alpha Serum', $serum->id, $customer->id, 'pending', $creator->id, '2026-01-10 10:00:00');
        $this->createSampleRequestForCount('TST2601-S9202', 'Alpha Toner', $toner->id, $customer->id, 'pending', $creator->id, '2026-01-20 10:00:00');
        $this->createSampleRequestForCount('TST2602-S9203', 'Beta Cream', $cream->id, $customer->id, 'release', $otherCreator->id, '2026-02-05 10:00:00');
        $this->createSampleRequestForCount('TST2512-S9204', 'Alpha Serum', $serum->id, $customer->id, 'pending', $creator->id, '2025-12-05 10:00:00');

        $total = $this->toolPayload($user, SampleRequestsTool::class, [
            'group_by' => 'total',
            'request_prefix' => 'TST',
            'year' => 2026,
        ]);

        $this->assertSame(3, $total['meta']['total']);
        $this->assertSame([['key' => 'total', 'label' => 'Total', 'count' => 3]], $total['data']);
        $this->assertNull($total['chart']);

        $status = $this->toolPayload($user, SampleRequestsTool::class, [
            'group_by' => 'status',
            'request_prefix' => 'TST',
        ]);

        $pending = collect($status['data'])->firstWhere('key', 'pending');
        $release = collect($status['data'])->firstWhere('key', 'release');

        $this->assertSame(4, $status['meta']['total']);
        $this->assertSame(3, $pending['count']);
        $this->assertSame('Menunggu Review', $pending['label']);
        $this->assertSame(1, $release['count']);

        $monthly = $this->toolPayload($user, SampleRequestsTool::class, [
            'group_by' => 'month',
            'request_prefix' => 'TST',
            'year' => 2026,
        ]);

        $this->assertSame(3, $monthly['meta']['total']);
        $this->assertCount(12, $monthly['data']);
        $this->assertSame(2, $monthly['data'][0]['count']);
        $this->assertSame(1, $monthly['data'][1]['count']);
        $this->assertSame(0, $monthly['data'][2]['count']);
        $this->assertSame('Jan 2026', $monthly['data'][0]['label']);
        $this->assertCount(12, $monthly['chart']['labels']);
        $this->assertCount(12, $monthly['chart']['values']);
        $this->assertSame('Jan', $monthly['chart']['labels'][0]);
        $this->assertSame([2, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0], $monthly['chart']['values']);

        $byCreator = $this->toolPayload($user, SampleRequestsTool::class, [
            'group_by' => 'creator',
            'request_prefix' => 'TST',
        ]);

        $this->assertSame(3, collect($byCreator['data'])->firstWhere('key', $creator->id)['count']);
        $this->assertSame(1, collect($byCreator['data'])->firstWhere('key', $otherCreator->id)['count']);

        $byProduct = $this->toolPayload($user, SampleRequestsTool::class, [
            'group_by' => 'product',
            'request_prefix' => 'TST',
            'year' => 2026,
        ]);

        $this->assertSame(1, collect($byProduct['data'])->firstWhere('key', 'Alpha Serum')['count']);
        $this->assertSame(1, collect($byProduct['data'])->firstWhere('key', 'Alpha Toner')['count']);
        $this->assertSame(1, collect($byProduct['data'])->firstWhere('key', 'Beta Cream')['count']);
    }

    public function test_sample_requests_tool_filters_by_sales_pic_and_request_type(): void
    {
        $user = $this->userWithPermissions(['monitoring all sample requests']);
        $customer = Customer::firstOrFail();
        $salesUser = User::factory()->create(['is_active' => true]);
        $otherSalesUser = User::factory()->create(['is_active' => true]);
        $category = ProductCategory::firstOrFail();
        $creator = User::factory()->create(['is_active' => true]);

        $customer->update(['sales_pic_id' => $salesUser->id]);
        $customerOther = Customer::factory()->create(['sales_pic_id' => $otherSalesUser->id]);

        $requestWithSales = $this->createSampleRequestForCount('TST2611-S4001', 'Alpha Serum', $category->id, $customer->id, 'release', $creator->id, '2026-11-10 10:00:00');
        $requestWithOtherSales = $this->createSampleRequestForCount('TST2611-S4002', 'Beta Cream', $category->id, $customerOther->id, 'release', $creator->id, '2026-11-11 10:00:00');
        $this->createSampleRequestForCount('RND2611-S4003', 'Alpha Serum', $category->id, $customer->id, 'release', $creator->id, '2026-11-12 10:00:00');
        $this->createSampleRequestForCount('TST2611-S4004', 'Alpha Serum', $category->id, $customer->id, 'release', $creator->id, '2026-11-13 10:00:00', ['is_innovation' => true]);

        $bySalesPrefix = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_prefix' => 'TST',
            'sales_pic' => $salesUser->name,
        ]);

        $this->assertSame(2, $bySalesPrefix['meta']['total']);
        $salesNumbers = collect($bySalesPrefix['data'])->pluck('no_request');
        $this->assertContains('TST2611-S4001', $salesNumbers);
        $this->assertSame(
            $salesUser->name,
            collect($bySalesPrefix['data'])->firstWhere('no_request', 'TST2611-S4001')['sales_name'],
        );

        $bySalesId = $this->toolPayload($user, SampleRequestsTool::class, [
            'sales_pic_filter' => $salesUser->id,
            'request_prefix' => 'TST',
        ]);

        $this->assertSame(2, $bySalesId['meta']['total']);

        $byOtherSales = $this->toolPayload($user, SampleRequestsTool::class, [
            'sales_pic_filter' => $otherSalesUser->id,
        ]);

        $this->assertSame(1, $byOtherSales['meta']['total']);
        $this->assertSame($requestWithOtherSales->no_request, $byOtherSales['data'][0]['no_request']);

        $rndOnly = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_type' => 'rnd',
        ]);

        $this->assertContains('RND2611-S4003', collect($rndOnly['data'])->pluck('no_request'));
        $this->assertNotContains('TST2611-S4001', collect($rndOnly['data'])->pluck('no_request'));

        $nonRndOnly = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_type' => 'non_rnd',
            'request_prefix' => 'TST',
        ]);

        $this->assertNotContains('RND2611-S4003', collect($nonRndOnly['data'])->pluck('no_request'));
        $this->assertContains('TST2611-S4001', collect($nonRndOnly['data'])->pluck('no_request'));
        $this->assertContains('TST2611-S4002', collect($nonRndOnly['data'])->pluck('no_request'));

        $innovationOnly = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_type' => 'innovation',
        ]);

        $this->assertContains('TST2611-S4004', collect($innovationOnly['data'])->pluck('no_request'));
    }

    public function test_sample_requests_tool_filters_by_has_formula_delivery_and_feedback_status(): void
    {
        $user = $this->userWithPermissions(['monitoring all sample requests']);
        $customer = Customer::firstOrFail();
        $category = ProductCategory::firstOrFail();
        $employee = Employee::firstOrFail();
        $unit = Uom::firstOrFail();
        $creator = User::factory()->create(['is_active' => true]);

        $withFormula = $this->createSampleRequestForCount('TST2611-S6001', 'Alpha Serum', $category->id, $customer->id, 'release', $creator->id, '2026-11-10 10:00:00');
        $withoutFormula = $this->createSampleRequestForCount('TST2611-S6002', 'Beta Cream', $category->id, $customer->id, 'pending', $creator->id, '2026-11-11 10:00:00');

        Formula::create([
            'formula_no' => 'F-TST-6001',
            'sequence_no' => 1,
            'trial_no' => 1,
            'trial_date' => '2026-11-10',
            'sample_request_id' => $withFormula->id,
            'customer_id' => $customer->id,
            'product_name' => 'Alpha Serum',
            'netto' => 100,
            'unit' => 'ml',
            'status' => 'release',
            'created_by' => $creator->id,
        ]);

        $delivery = SampleDelivery::create([
            'sj_no' => 'TST2611-S6001/SJ/260110',
            'delivery_date' => '2026-11-12',
            'customer_id' => $customer->id,
            'sender_id' => $employee->id,
            'receiver_name' => 'Buyer One',
            'delivery_address' => 'Jl. Test',
            'status_delivery' => 'sent',
        ]);

        SampleDeliveryItem::create([
            'delivery_id' => $delivery->id,
            'formula_id' => Formula::where('formula_no', 'F-TST-6001')->firstOrFail()->id,
            'unit_id' => $unit->id,
            'netto_custom' => 100,
            'qty_send' => 1,
            'status_item' => 'received',
            'feedback_notes' => 'Looks good',
            'feedback_date' => '2026-11-13 10:00:00',
        ]);

        $hasFormulaTrue = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_prefix' => 'TST',
            'has_formula' => true,
        ]);

        $this->assertSame(1, $hasFormulaTrue['meta']['total']);
        $this->assertSame($withFormula->no_request, $hasFormulaTrue['data'][0]['no_request']);

        $hasFormulaFalse = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_prefix' => 'TST',
            'has_formula' => false,
        ]);

        $this->assertSame(1, $hasFormulaFalse['meta']['total']);
        $this->assertSame($withoutFormula->no_request, $hasFormulaFalse['data'][0]['no_request']);

        $deliverySent = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_prefix' => 'TST',
            'delivery_status' => 'sent',
        ]);

        $this->assertSame(1, $deliverySent['meta']['total']);
        $this->assertSame($withFormula->no_request, $deliverySent['data'][0]['no_request']);

        $deliveryNone = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_prefix' => 'TST',
            'delivery_status' => 'none',
        ]);

        $this->assertSame(1, $deliveryNone['meta']['total']);
        $this->assertSame($withoutFormula->no_request, $deliveryNone['data'][0]['no_request']);

        $feedbackHas = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_prefix' => 'TST',
            'feedback_status' => 'has_feedback',
        ]);

        $this->assertSame(1, $feedbackHas['meta']['total']);

        $feedbackNone = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_prefix' => 'TST',
            'feedback_status' => 'none',
        ]);

        $this->assertSame(1, $feedbackNone['meta']['total']);
        $this->assertSame($withoutFormula->no_request, $feedbackNone['data'][0]['no_request']);

        $feedbackReceived = $this->toolPayload($user, SampleRequestsTool::class, [
            'request_prefix' => 'TST',
            'feedback_status' => 'received',
        ]);

        $this->assertSame(1, $feedbackReceived['meta']['total']);

        GlobalMcpServer::actingAs($user)
            ->tool(SampleRequestsTool::class, ['request_prefix' => 'TST', 'delivery_status' => 'bogus'])
            ->assertHasErrors(['Unsupported delivery_status value. Use all, none, draft, sent, received, revision, cancelled.']);
    }

    public function test_sample_requests_tool_tracking_progress_and_sections(): void
    {
        foreach ([
            'view sample request tracking',
            'view delivery notes',
            'view bpom',
            'view product approvals',
            'view sample feedback',
            'view formulas',
            'view formulas all status',
        ] as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $user = $this->userWithPermissions([
            'monitoring all sample requests',
            'view sample request tracking',
            'view formulas',
            'view formulas all status',
            'view delivery notes',
            'view sample feedback',
            'view product approvals',
            'view bpom',
        ]);
        $customer = Customer::firstOrFail();
        $brand = Brand::firstOrFail();
        $category = ProductCategory::firstOrFail();
        $employee = Employee::firstOrFail();
        $unit = Uom::firstOrFail();
        $creator = User::factory()->create(['is_active' => true]);

        $trackedRequest = $this->createSampleRequestForCount('TST2611-S3001', 'Tracking Alpha', $category->id, $customer->id, 'release', $creator->id, '2026-11-10 10:00:00');
        $this->createSampleRequestForCount('TST2611-S3002', 'Tracking Beta', $category->id, $customer->id, 'pending', $creator->id, '2026-11-11 10:00:00');

        $formula = Formula::create([
            'formula_no' => 'F-TST-3001',
            'sequence_no' => 1,
            'trial_no' => 1,
            'trial_date' => '2026-11-10',
            'sample_request_id' => $trackedRequest->id,
            'customer_id' => $customer->id,
            'product_name' => 'Tracking Alpha',
            'netto' => 100,
            'unit' => 'ml',
            'status' => 'release',
            'created_by' => $creator->id,
        ]);

        $delivery = SampleDelivery::create([
            'sj_no' => 'TST2611-S3001/SJ/260110',
            'delivery_date' => '2026-11-12',
            'customer_id' => $customer->id,
            'sender_id' => $employee->id,
            'receiver_name' => 'Buyer One',
            'delivery_address' => 'Jl. Test',
            'status_delivery' => 'sent',
        ]);

        $item = SampleDeliveryItem::create([
            'delivery_id' => $delivery->id,
            'formula_id' => $formula->id,
            'unit_id' => $unit->id,
            'netto_custom' => 100,
            'qty_send' => 1,
            'status_item' => 'received',
            'feedback_notes' => json_encode(['note' => 'Good']),
            'feedback_date' => '2026-11-13 10:00:00',
        ]);

        $approval = ProductApproval::create([
            'approval_no' => 'APV-TST-3001',
            'formula_id' => $formula->id,
            'status' => 'waiting_signoff',
            'created_by' => $creator->id,
        ]);

        $bpom = Bpom::create([
            'code' => 'BPOM/TST/3001',
            'brand_id' => $brand->id,
            'request_date' => '2026-11-14',
            'created_by' => $creator->id,
        ]);

        BpomProduct::create([
            'bpom_id' => $bpom->id,
            'formula_id' => $formula->id,
            'product_name' => 'Tracking Alpha',
        ]);

        $revisionFormula = Formula::create([
            'formula_no' => 'F-TST-3002',
            'sequence_no' => 2,
            'trial_no' => 2,
            'trial_date' => '2026-11-12',
            'sample_request_id' => $trackedRequest->id,
            'customer_id' => $customer->id,
            'product_name' => 'Tracking Alpha',
            'netto' => 100,
            'unit' => 'ml',
            'status' => 'checking',
            'created_by' => $creator->id,
        ]);

        FeedbackRevision::create([
            'feedback_item_id' => $item->id,
            'original_formula_id' => $formula->id,
            'revision_formula_id' => $revisionFormula->id,
            'created_by' => $creator->id,
        ]);

        $payload = $this->toolPayload($user, SampleRequestsTool::class, [
            'sample_request_id' => $trackedRequest->id,
            'tracking' => true,
        ]);

        $progress = $payload['progress'];

        $this->assertTrue($progress['formula']['exists']);
        $this->assertSame(2, $progress['formula']['count']);
        $this->assertContains($progress['formula']['latest_status'], ['release', 'checking']);
        $this->assertTrue($progress['delivery']['exists']);
        $this->assertSame(1, $progress['delivery']['count']);
        $this->assertSame('sent', $progress['delivery']['latest_status']);
        $this->assertTrue($progress['feedback']['exists']);
        $this->assertGreaterThanOrEqual(1, $progress['feedback']['count']);
        $this->assertTrue($progress['approval']['exists']);
        $this->assertSame('APV-TST-3001', $progress['approval']['approval_no']);
        $this->assertTrue($progress['bpom']['exists']);
        $this->assertSame(1, $progress['bpom']['count']);

        $sections = $payload['sections'];

        $formulaData = collect($sections['formula']['data'])->keyBy('formula_no');
        $this->assertTrue($formulaData->has('F-TST-3001'));
        $this->assertTrue($formulaData->has('F-TST-3002'));
        $this->assertTrue($formulaData['F-TST-3001']['has_delivery']);
        $this->assertFalse($formulaData['F-TST-3001']['has_specification']);
        $this->assertTrue($formulaData['F-TST-3001']['has_product_approval']);
        $this->assertTrue($formulaData['F-TST-3001']['has_bpom']);

        $deliverySection = $sections['delivery'];
        $this->assertSame('TST2611-S3001/SJ/260110', $deliverySection['data'][0]['sj_no']);
        $this->assertSame('Buyer One', $deliverySection['data'][0]['receiver_name']);
        $this->assertCount(1, $deliverySection['data'][0]['items']);
        $this->assertSame('received', $deliverySection['data'][0]['items'][0]['status_item']);

        $feedbackSection = $sections['feedback'];
        $this->assertCount(1, $feedbackSection['data']);
        $this->assertSame([['note' => 'Good']], $feedbackSection['data'][0]['feedback_notes']);
        $this->assertSame('F-TST-3002', $feedbackSection['data'][0]['revisions'][0]['revision_formula_no']);

        $approvalSection = $sections['approval'];
        $this->assertSame('APV-TST-3001', $approvalSection['data'][0]['approval_no']);
        $this->assertSame('waiting_signoff', $approvalSection['data'][0]['status']);

        $bpomSection = $sections['bpom'];
        $this->assertSame('BPOM/TST/3001', $bpomSection['data'][0]['code']);
        $this->assertSame('Tracking Alpha', $bpomSection['data'][0]['products']);

        $restricted = $this->toolPayload($user, SampleRequestsTool::class, [
            'sample_request_id' => $trackedRequest->id,
            'include' => ['formula'],
        ]);

        $this->assertSame($sections['formula'], $restricted['sections']['formula']);
        $this->assertArrayNotHasKey('delivery', $restricted['sections']);

        $limitedUser = $this->userWithPermissions([
            'monitoring all sample requests',
            'view sample request tracking',
        ]);

        $limited = $this->toolPayload($limitedUser, SampleRequestsTool::class, [
            'sample_request_id' => $trackedRequest->id,
            'tracking' => true,
        ]);

        $this->assertFalse($limited['sections']['formula']['available']);
        $this->assertFalse($limited['sections']['delivery']['available']);
        $this->assertArrayHasKey('reason', $limited['sections']['delivery']);
    }

    public function test_mcp_http_endpoint_exposes_module_tools_for_permitted_user(): void
    {
        $user = $this->userWithPermissions($this->modulePermissions());

        Passport::actingAs($user, ['mcp:use']);

        $toolNames = $this->httpToolNames(10);

        $this->assertContains('list_formula_specifications', $toolNames);
        $this->assertContains('get_formula_specification', $toolNames);
        $this->assertContains('list_procedures', $toolNames);
        $this->assertContains('get_procedure', $toolNames);
        $this->assertContains('list_formulation_verifications', $toolNames);
        $this->assertContains('get_formulation_verification', $toolNames);
        $this->assertContains('list_expired_products', $toolNames);
        $this->assertContains('list_stability_headers', $toolNames);
        $this->assertContains('list_stability_files', $toolNames);
        $this->assertContains('get_stability_header', $toolNames);
        $this->assertContains('list_pending_formula_requests', $toolNames);
        $this->assertContains('sample_requests', $toolNames);
        $this->assertContains('management_prices', $toolNames);
        $this->assertContains('purchase_orders', $toolNames);
        $this->assertNotContains('list_prices', $toolNames);
        $this->assertNotContains('get_price', $toolNames);
    }

    public function test_sample_deliveries_requires_delivery_permission(): void
    {
        $this->assertToolListContainsForPermissions(['view delivery notes'], 'sample_deliveries');
        $this->assertToolListContainsForPermissions(['view delivery monitoring'], 'sample_deliveries');

        $user = $this->userWithPermissions(['view sample feedback']);

        Passport::actingAs($user, ['mcp:use']);

        $toolNames = $this->httpToolNames(12);

        $this->assertNotContains('sample_deliveries', $toolNames);
    }

    public function test_management_prices_registration_follows_section_permissions(): void
    {
        $this->assertToolListContainsForPermissions(['view raw prices'], 'management_prices');
        $this->assertToolListContainsForPermissions(['view hpp calculations'], 'management_prices');
        $this->assertToolListContainsForPermissions(['view quotations'], 'management_prices');
        $this->assertToolListContainsForPermissions(['manage costing parameters'], 'management_prices');

        $user = $this->userWithPermissions(['view sample feedback']);

        Passport::actingAs($user, ['mcp:use']);

        $toolNames = $this->httpToolNames(15);

        $this->assertNotContains('management_prices', $toolNames);
    }

    public function test_purchase_orders_requires_purchase_order_in_permission(): void
    {
        $this->assertToolListContainsForPermissions(['view purchase orders in'], 'purchase_orders');

        $user = $this->userWithPermissions(['view sample feedback']);

        Passport::actingAs($user, ['mcp:use']);

        $toolNames = $this->httpToolNames(16);

        $this->assertNotContains('purchase_orders', $toolNames);
        $this->assertNotContains('list_purchase_orders', $toolNames);
        $this->assertNotContains('get_purchase_order', $toolNames);
    }

    public function test_purchase_orders_finance_requires_price_permission(): void
    {
        $user = $this->userWithPermissions(['view purchase orders in']);

        GlobalMcpServer::actingAs($user)
            ->tool(PurchaseOrdersTool::class, [
                'section' => 'finance',
                'report' => 'summary',
            ])
            ->assertHasErrors(['You do not have permission to view purchase order prices.']);
    }

    public function test_invoices_requires_invoice_price_permission(): void
    {
        $user = $this->userWithPermissions(['view invoices']);

        Passport::actingAs($user, ['mcp:use']);

        $this->assertNotContains('invoices', $this->httpToolNames(31));

        $allowed = $this->userWithPermissions(['view purchase order price invoice']);
        $payload = $this->toolPayload($allowed, InvoicesTool::class, [
            'section' => 'finance',
            'report' => 'summary',
        ]);

        $this->assertSame('finance', $payload['meta']['section']);
    }

    public function test_delivery_notes_requires_view_delivery_notes_permission(): void
    {
        $user = $this->userWithPermissions(['view purchase orders in']);

        Passport::actingAs($user, ['mcp:use']);

        $this->assertNotContains('delivery_notes', $this->httpToolNames(32));

        $allowed = $this->userWithPermissions(['view delivery notes']);
        $payload = $this->toolPayload($allowed, DeliveryNotesTool::class, [
            'section' => 'header',
            'count_only' => true,
        ]);

        $this->assertTrue($payload['meta']['count_only']);
    }

    public function test_procurement_order_tools_format_received_date_from_raw_string(): void
    {
        $user = $this->userWithPermissions(['view procurement orders']);
        $order = ProcurementOrder::create([
            'po_number' => 'MCPRCV'.Str::random(6),
            'po_date' => '2026-11-01',
            'supplier_id' => Supplier::firstOrFail()->id,
            'created_by' => $user->id,
            'received_date' => '2026-11-10',
        ]);

        $list = $this->toolPayload($user, ListProcurementOrderTool::class, [
            'q' => 'MCPRCV',
        ]);

        $this->assertSame(1, $list['meta']['total']);
        $this->assertSame('2026-11-10', $list['data'][0]['received_date']);

        $detail = $this->toolPayload($user, GetProcurementOrderTool::class, [
            'procurement_order_id' => $order->id,
        ]);

        $this->assertSame('2026-11-10', $detail['data']['received_date']);
    }

    public function test_mcp_audit_flags_bulk_module_requests(): void
    {
        $user = $this->userWithPermissions(['view procedures']);

        Log::spy();

        Passport::actingAs($user, ['mcp:use']);

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 11,
            'method' => 'tools/call',
            'params' => [
                'name' => 'list_procedures',
                'arguments' => [
                    'per_page' => 100,
                ],
            ],
        ])->assertOk();

        Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context): bool {
            return $message === 'MCP_AUDIT'
                && ($context['event'] ?? null) === 'mcp.request'
                && ($context['tools'][0] ?? null) === 'list_procedures'
                && in_array('max_page_size', $context['flags'] ?? [], true)
                && ($context['response']['messages'][0]['row_count'] ?? null) === 25;
        });
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function userWithPermissions(array $permissions): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->givePermissionTo(
            Permission::whereIn('name', $permissions)->where('guard_name', 'web')->get()
        );
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function assertToolListContainsForPermissions(array $permissions, string $toolName): void
    {
        $user = $this->userWithPermissions($permissions);

        Passport::actingAs($user, ['mcp:use']);

        $this->assertContains($toolName, $this->httpToolNames(13));
    }

    /**
     * @return array<int, string>
     */
    private function httpToolNames(int $id = 13): array
    {
        $names = [];
        $cursor = null;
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

            $names = array_merge(
                $names,
                collect($response->json('result.tools'))->pluck('name')->all()
            );

            $cursor = $response->json('result.nextCursor');
        } while (is_string($cursor));

        return $names;
    }

    /**
     * @param  array<int, class-string<Tool>>  $tools
     */
    private function assertModuleToolsNotRegistered(User $user, array $tools): void
    {
        foreach ($tools as $tool) {
            GlobalMcpServer::actingAs($user)
                ->tool($tool)
                ->assertNotRegistered();
        }
    }

    /**
     * @param  array<int, class-string<Tool>>  $except
     * @return array<int, class-string<Tool>>
     */
    private function moduleToolsExcept(array $except): array
    {
        return array_values(array_diff($this->moduleTools(), $except));
    }

    /**
     * @return array<int, class-string<Tool>>
     */
    private function moduleTools(): array
    {
        return [
            ListFormulaSpecificationsTool::class,
            GetFormulaSpecificationTool::class,
            ListProceduresTool::class,
            GetProcedureTool::class,
            ListFormulationVerificationsTool::class,
            GetFormulationVerificationTool::class,
            ListExpiredProductsTool::class,
            ListStabilityHeadersTool::class,
            ListStabilityFilesTool::class,
            GetStabilityHeaderTool::class,
            ListPendingFormulaRequestsTool::class,
            SampleRequestsTool::class,
            ManagementPricesTool::class,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function modulePermissions(): array
    {
        return [
            'view formula specifications',
            'view procedures',
            'view formulation verification',
            'view rnd expired products',
            'view stability',
            'view pending requests',
            'view marketing sample requests',
            'view delivery notes',
            'view purchase orders in',
            'view raw prices',
            'view hpp calculations',
            'view quotations',
            'manage costing parameters',
        ];
    }

    private function createSampleRequestForCount(
        string $noRequest,
        string $productName,
        int $categoryId,
        int $customerId,
        string $status,
        int $creatorId,
        string $createdAt,
        array $attributes = [],
    ): SampleRequest {
        $sampleRequest = SampleRequest::create(array_merge([
            'no_request' => $noRequest,
            'customer_id' => $customerId,
            'category_id' => $categoryId,
            'product_name' => $productName,
            'type_request' => 'New Product',
            'product_purpose' => 'MCP filter test',
            'status' => $status,
            'created_by' => $creatorId,
        ], $attributes));

        $sampleRequest->forceFill(['created_at' => $createdAt])->save();

        return $sampleRequest;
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
