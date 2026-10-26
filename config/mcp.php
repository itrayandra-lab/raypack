<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Redirect Domains
    |--------------------------------------------------------------------------
    |
    | These domains are the domains that OAuth clients are permitted to use
    | for redirect URIs. Each domain should be specified with its scheme
    | and host. Domains not in this list will raise validation errors.
    |
    | An "*" may be used to allow all domains.
    |
    */

    'redirect_domains' => [
        '*',
        // 'https://example.com',
        // 'http://localhost',
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed Custom Schemes
    |--------------------------------------------------------------------------
    |
    | Native desktop OAuth clients like Cursor and VS Code use private-use URI
    | schemes (RFC 8252) for redirect callbacks instead of standard schemes
    | like HTTPS. Here, you may list which custom schemes you will allow.
    |
    */

    'custom_schemes' => [
        // 'claude',
        // 'cursor',
        // 'vscode',
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization Server
    |--------------------------------------------------------------------------
    |
    | Here you may configure the OAuth authorization server issuer identifier
    | per RFC 8414. This value appears in your protected resource and auth
    | server metadata endpoints. When null, this defaults to `url('/')`.
    |
    */

    'authorization_server' => null,

    /*
    |--------------------------------------------------------------------------
    | Allowed OAuth Client IDs
    |--------------------------------------------------------------------------
    |
    | When populated, only access tokens issued to these Passport client IDs
    | may access the MCP servers. Leave empty to allow any registered client.
    |
    */

    'allowed_client_ids' => array_values(array_filter(
        explode(',', (string) env('MCP_ALLOWED_CLIENT_IDS', ''))
    )),

    'rate_limit' => (int) env('MCP_RATE_LIMIT', 30),

    'limits' => [
        'max_per_page' => (int) env('MCP_MAX_PER_PAGE', 25),
        'max_rows' => (int) env('MCP_MAX_ROWS', 250),
    ],

    'audit' => [
        'enabled' => (bool) env('MCP_AUDIT_ENABLED', true),
        'max_payload_chars' => (int) env('MCP_AUDIT_MAX_PAYLOAD_CHARS', 2000),
        'many_queries' => (int) env('MCP_AUDIT_MANY_QUERIES', 50),
        'slow_db_ms' => (int) env('MCP_AUDIT_SLOW_DB_MS', 1000),
        'slow_request_ms' => (int) env('MCP_AUDIT_SLOW_REQUEST_MS', 5000),
        'high_memory_mb' => (int) env('MCP_AUDIT_HIGH_MEMORY_MB', 64),
        'large_response_kb' => (int) env('MCP_AUDIT_LARGE_RESPONSE_KB', 1024),
    ],

    /*
    |--------------------------------------------------------------------------
    | Tool Search
    |--------------------------------------------------------------------------
    |
    | Here you may configure the limits enforced during tool search. The max
    | number of tool calls limits how many tools search requests can call
    | while the maximum output bytes value will limit the result sizes.
    |
    */

    'tool_search' => [
        'max_tool_calls' => 10,
        'max_output_bytes' => 65_536,
    ],

    /*
    |--------------------------------------------------------------------------
    | MCP Clients
    |--------------------------------------------------------------------------
    |
    | Here you may configure named MCP clients that connect to external MCP
    | servers. Every client may define a URL for the remote server, or a
    | command and arguments for local servers plus connection options.
    |
    */

    'clients' => [
        'github' => [
            'url' => env('MCP_GITHUB_URL', 'https://api.githubcopilot.com/mcp/'),
            'token' => env('MCP_GITHUB_TOKEN'),
            'headers' => [
                'X-MCP-Readonly' => 'true',
            ],
        ],

        'linear' => [
            'url' => env('MCP_LINEAR_URL', 'https://mcp.linear.app/mcp'),
            'token' => env('MCP_LINEAR_TOKEN'),
        ],

        'playwright' => [
            'command' => 'npx',
            'args' => ['-y', '@playwright/mcp@latest', '--headless'],
        ],
    ],

];
