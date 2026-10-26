<?php

use App\Http\Middleware\AuditMcpActivity;
use App\Http\Middleware\EnsureMcpClient;
use App\Mcp\OAuth\OAuthRegisterController;
use App\Mcp\Servers\RndFormulaServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

Mcp::oauthRoutes(registration: false);

Route::post('/oauth/register', OAuthRegisterController::class)
    ->middleware([AuditMcpActivity::class, 'throttle:10,1'])
    ->name('mcp.oauth.register');

Mcp::web('/mcp/rnd', RndFormulaServer::class)
    ->middleware([AuditMcpActivity::class, 'auth:api', 'throttle:mcp', EnsureMcpClient::class]);
