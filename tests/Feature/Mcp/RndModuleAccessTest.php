<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\RndFormulaServer;
use App\Mcp\Tools\GetFormulaSpecificationTool;
use App\Mcp\Tools\GetFormulationVerificationTool;
use App\Mcp\Tools\GetFormulaTool;
use App\Mcp\Tools\GetProcedureTool;
use App\Mcp\Tools\GetSampleRequestTool;
use App\Mcp\Tools\GetStabilityHeaderTool;
use App\Mcp\Tools\ListExpiredProductsTool;
use App\Mcp\Tools\ListFormulaSpecificationsTool;
use App\Mcp\Tools\ListFormulationVerificationsTool;
use App\Mcp\Tools\ListPendingFormulaRequestsTool;
use App\Mcp\Tools\ListProceduresTool;
use App\Mcp\Tools\ListSampleRequestsTool;
use App\Mcp\Tools\ListStabilityFilesTool;
use App\Mcp\Tools\ListStabilityHeadersTool;
use App\Mcp\Tools\WhoAmITool;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Formula;
use App\Models\FormulaSpecification;
use App\Models\ProductCategory;
use App\Models\ProductionItem;
use App\Models\PurchaseOrderItem;
use App\Models\SampleRequest;
use App\Models\StabilityDetailFile;
use App\Models\StabilityHeader;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Testing\Fluent\AssertableJson;
use Laravel\Mcp\Server\Tool;
use Laravel\Passport\Passport;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RndModuleAccessTest extends TestCase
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

        $withoutProcedures = $this->toolPayload($formulaUser, GetFormulaTool::class, [
            'formula_id' => $formula->id,
        ]);

        $this->assertTrue($withoutProcedures['procedures_restricted']);
        $this->assertNull($withoutProcedures['procedures']);

        $proceduresUser = $this->userWithPermissions([
            'view formulas',
            'view formulas all status',
            'view procedures',
        ]);

        $withProcedures = $this->toolPayload($proceduresUser, GetFormulaTool::class, [
            'formula_id' => $formula->id,
        ]);

        $this->assertFalse($withProcedures['procedures_restricted']);
        $this->assertCount($formula->procedures()->count(), $withProcedures['procedures']);
    }

    public function test_module_tools_are_hidden_without_module_permissions(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->assertModuleToolsNotRegistered($user, $this->moduleToolsExcept([]));

        $identity = $this->toolPayload($user, WhoAmITool::class);

        $this->assertSame([
            'formula_specifications' => false,
            'procedures' => false,
            'formulation_verification' => false,
            'expired_products' => false,
            'stability' => false,
            'pending_formula_requests' => false,
            'sample_requests' => null,
        ], $identity['rnd_access']);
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

        RndFormulaServer::actingAs($withoutPermission)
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

        $payload = $this->toolPayload($user, ListSampleRequestsTool::class, [
            'per_page' => 5,
        ]);

        $this->assertSame('marketing', $payload['meta']['filters']['mode']);
        $this->assertSame($expectedTotal, $payload['meta']['total']);
        $this->assertCount(5, $payload['data']);

        foreach ($payload['data'] as $request) {
            $this->assertSame('LCA', substr($request['no_request'], 0, 3));
        }

        $detail = $this->toolPayload($user, GetSampleRequestTool::class, [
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

        $payload = $this->toolPayload($user, GetSampleRequestTool::class, [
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

        $payload = $this->toolPayload($user, ListSampleRequestsTool::class, [
            'per_page' => 5,
        ]);

        $this->assertSame('rnd', $payload['meta']['filters']['mode']);
        $this->assertSame($expectedTotal, $payload['meta']['total']);
        $this->assertNull(collect($payload['data'])->firstWhere('no_request', $hiddenRequest->no_request));

        $newOnly = $this->toolPayload($user, ListSampleRequestsTool::class, [
            'status_filter' => 'new',
            'per_page' => 5,
        ]);

        $this->assertSame(0, $newOnly['meta']['total']);
        $this->assertSame([], $newOnly['data']);

        RndFormulaServer::actingAs($user)
            ->tool(GetSampleRequestTool::class, ['sample_request_id' => $hiddenRequest->id])
            ->assertHasErrors(['Sample request not found.']);
    }

    public function test_monitoring_permission_grants_sample_request_access(): void
    {
        $user = $this->userWithPermissions(['monitoring all sample requests']);
        $company = Company::where('code', 'LCA')->firstOrFail();
        $user->companies()->attach($company->id);

        $expectedTotal = SampleRequest::whereRaw('LEFT(no_request, 3) = ?', ['LCA'])->count();

        $payload = $this->toolPayload($user, ListSampleRequestsTool::class, [
            'per_page' => 5,
        ]);

        $this->assertSame('monitoring', $payload['meta']['filters']['mode']);
        $this->assertSame($expectedTotal, $payload['meta']['total']);
    }

    public function test_mcp_http_endpoint_exposes_module_tools_for_permitted_user(): void
    {
        $user = $this->userWithPermissions($this->modulePermissions());

        Passport::actingAs($user, ['mcp:use']);

        $response = $this->postJson('/mcp/rnd', [
            'jsonrpc' => '2.0',
            'id' => 10,
            'method' => 'tools/list',
            'params' => [],
        ]);

        $response->assertOk();

        $toolNames = collect($response->json('result.tools'))->pluck('name')->all();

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
        $this->assertContains('list_sample_requests', $toolNames);
        $this->assertContains('get_sample_request', $toolNames);
    }

    public function test_mcp_audit_flags_bulk_module_requests(): void
    {
        $user = $this->userWithPermissions(['view procedures']);

        Log::spy();

        Passport::actingAs($user, ['mcp:use']);

        $this->postJson('/mcp/rnd', [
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
        $user->givePermissionTo($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    /**
     * @param  array<int, class-string<Tool>>  $tools
     */
    private function assertModuleToolsNotRegistered(User $user, array $tools): void
    {
        foreach ($tools as $tool) {
            RndFormulaServer::actingAs($user)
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
            ListSampleRequestsTool::class,
            GetSampleRequestTool::class,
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
        ];
    }

    /**
     * @param  class-string<Tool>  $tool
     * @return array<string, mixed>
     */
    private function toolPayload(User $user, string $tool, array $arguments = []): array
    {
        $payload = [];

        RndFormulaServer::actingAs($user)
            ->tool($tool, $arguments)
            ->assertOk()
            ->assertStructuredContent(function (AssertableJson $json) use (&$payload): void {
                $json->etc();
                $payload = $json->toArray();
            });

        return $payload;
    }
}
