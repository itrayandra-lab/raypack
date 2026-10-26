<?php

declare(strict_types=1);

namespace App\Mcp\OAuth;

use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Http\Controllers\OAuthRegisterController as BaseOAuthRegisterController;
use Laravel\Mcp\Server\Registrar;

class OAuthRegisterController extends BaseOAuthRegisterController
{
    protected function grantMcpScope(mixed $client): void
    {
        if (! $client instanceof Model) {
            return;
        }

        $scopes = $client->refresh()->getAttribute('scopes');
        $scopes = is_array($scopes) ? $scopes : [];

        if (in_array(Registrar::OAUTH_SCOPE, $scopes, true)) {
            return;
        }

        $client->forceFill(['scopes' => [...$scopes, Registrar::OAUTH_SCOPE]])->save();
    }
}
