<?php

namespace App\Providers;

use App\Mcp\Audit\McpAudit;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Client;
use Laravel\Passport\Events\AccessTokenCreated;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Paksa HTTPS hanya di production. Di local (http://erp.test)
        // forceScheme membuat semua asset() jadi https:// sehingga 404
        // dan seluruh halaman tampil tanpa style.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::before(function ($user, $ability) {
            return $user->hasRole(['Super Admin', 'IT Raycorp']) ? true : null;
        });

        Passport::authorizationView(function ($parameters) {
            return view('mcp.authorize', $parameters);
        });

        Passport::tokensExpireIn(now()->addHours(8));
        Passport::refreshTokensExpireIn(now()->addDays(30));
        Passport::defaultScopes(['mcp:use']);

        RateLimiter::for('mcp', function (Request $request) {
            return Limit::perMinute((int) config('mcp.rate_limit', 60))->by($request->ip());
        });

        Event::listen(AccessTokenCreated::class, function (AccessTokenCreated $event): void {
            if (! McpAudit::enabled()) {
                return;
            }

            $client = Client::find($event->clientId);

            if (! $client || ! in_array('mcp:use', (array) $client->scopes, true)) {
                return;
            }

            $token = Passport::token()->find($event->tokenId);

            McpAudit::log('mcp.token_issued', [
                'user_id' => $event->userId,
                'oauth_client_id' => $event->clientId,
                'oauth_client_name' => McpAudit::text($client->name, 200),
                'scopes' => (array) ($token?->scopes ?? []),
                'grant_type' => request()->input('grant_type'),
                'ip' => request()->ip(),
                'user_agent' => McpAudit::text(request()->userAgent(), 500),
                'token_id' => $event->tokenId,
            ]);
        });

        RateLimiter::for('public-employee-names', function (Request $request) {
            $code = (string) $request->route('code');

            return [
                Limit::perMinute(30)->by('emp-names:ip:'.$request->ip()),
                Limit::perMinute(90)->by('emp-names:code:'.$code),
            ];
        });
    }
}
