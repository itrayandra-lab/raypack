<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            return $user->hasRole(['Super Admin', 'IT Raycorp']) ? true : null;
        });

        RateLimiter::for('public-employee-names', function (Request $request) {
            $code = (string) $request->route('code');

            return [
                Limit::perMinute(30)->by('emp-names:ip:' . $request->ip()),
                Limit::perMinute(90)->by('emp-names:code:' . $code),
            ];
        });
    }
}
