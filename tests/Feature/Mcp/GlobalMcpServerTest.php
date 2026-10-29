<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\GlobalMcpServer;
use App\Mcp\Tools\GetFormulaTool;
use App\Mcp\Tools\ListFormulasTool;
use App\Mcp\Tools\WhoAmITool;
use App\Models\Formula;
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

        $payload = $this->toolPayload($user, ListFormulasTool::class, [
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

        $customerPayload = $this->toolPayload($user, ListFormulasTool::class, [
            'search' => $formula->customer->nama_customer,
        ]);

        $this->assertSame($customerAjax->json('recordsFiltered'), $customerPayload['meta']['total']);

        $innovationAjax = $this->formulaDatatable($user, [
            'search' => ['value' => 'inovasi'],
        ]);

        $innovationPayload = $this->toolPayload($user, ListFormulasTool::class, [
            'search' => 'inovasi',
        ]);

        $this->assertSame($innovationAjax->json('recordsFiltered'), $innovationPayload['meta']['total']);
    }

    public function test_list_formulas_has_no_company_filter(): void
    {
        $user = User::findOrFail(1);

        $payload = $this->toolPayload($user, ListFormulasTool::class, [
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

        $payload = $this->toolPayload($user, ListFormulasTool::class, [
            'per_page' => 1,
        ]);

        $this->assertSame(['release'], $payload['meta']['allowed_statuses']);
        $this->assertSame(Formula::where('status', 'release')->count(), $payload['meta']['total']);
        $this->assertSame(['release'], collect($payload['data'])->pluck('status')->unique()->values()->all());

        GlobalMcpServer::actingAs($user)
            ->tool(GetFormulaTool::class, ['formula_id' => $draft->id])
            ->assertHasErrors(['Formula not found or not accessible.']);

        $detail = $this->toolPayload($user, GetFormulaTool::class, [
            'formula_id' => $release->id,
        ]);

        $this->assertSame($release->id, $detail['id']);
    }

    public function test_user_without_formula_permission_cannot_use_formula_tools(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        GlobalMcpServer::actingAs($user)
            ->tool(ListFormulasTool::class)
            ->assertNotRegistered();

        GlobalMcpServer::actingAs($user)
            ->tool(GetFormulaTool::class)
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

        $payload = $this->toolPayload($user, ListFormulasTool::class, [
            'per_page' => 1,
        ]);

        $this->assertSame('monitoring', $payload['meta']['access_mode']);
        $this->assertSame($expectedStatuses, $payload['meta']['allowed_statuses']);
        $this->assertSame(Formula::whereIn('status', $expectedStatuses)->count(), $payload['meta']['total']);

        $detail = $this->toolPayload($user, GetFormulaTool::class, [
            'formula_id' => $draft->id,
        ]);

        $this->assertSame($draft->id, $detail['id']);

        $identity = $this->toolPayload($user, WhoAmITool::class);

        $this->assertSame('monitoring', $identity['formula_access']);
        $this->assertSame($expectedStatuses, $identity['allowed_formula_statuses']);
    }

    public function test_list_formulas_caps_page_size_and_pagination_window(): void
    {
        $user = User::findOrFail(1);

        $firstPage = $this->toolPayload($user, ListFormulasTool::class, [
            'per_page' => 100,
            'page' => 1,
        ]);

        $this->assertCount(25, $firstPage['data']);
        $this->assertSame(25, $firstPage['meta']['per_page']);
        $this->assertSame(['max_per_page' => 25, 'max_rows' => 250, 'max_page' => 10], $firstPage['meta']['limits']);
        $this->assertIsArray($firstPage['meta']['counts']);

        $lastPage = $this->toolPayload($user, ListFormulasTool::class, [
            'per_page' => 25,
            'page' => 10,
        ]);

        $this->assertCount(25, $lastPage['data']);
        $this->assertNull($lastPage['meta']['counts']);

        GlobalMcpServer::actingAs($user)
            ->tool(ListFormulasTool::class, ['per_page' => 25, 'page' => 11])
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
        $this->assertContains('list_formulas', $toolNames);
        $this->assertContains('get_formula', $toolNames);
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

        $this->assertContains('list_formulas', $toolNames);
        $this->assertContains('get_formula', $toolNames);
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
                'name' => 'list_formulas',
                'arguments' => [
                    'status' => 'all',
                    'per_page' => 100,
                ],
            ],
        ])->assertOk();

        Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context): bool {
            return $message === 'MCP_AUDIT'
                && ($context['event'] ?? null) === 'mcp.request'
                && ($context['tools'][0] ?? null) === 'list_formulas'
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
            'list_formulas',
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

        $payload = $this->toolPayload($user, GetFormulaTool::class, [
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
