<?php

use Illuminate\Foundation\Application;
use Spatie\Permission\Middleware\RoleMiddleware;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\LogSecurityEvents;
use App\Http\Middleware\ApiKeyMiddleware;
use App\Http\Middleware\SecurityHeaders;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware(['throttle:5,1'])
                ->group(base_path('routes/testing.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
             'role' => RoleMiddleware::class,
             'permission' => PermissionMiddleware::class,
             'setlocale' => SetLocale::class,
             'log.security' => LogSecurityEvents::class,
             'api.key' => ApiKeyMiddleware::class,
             'cache.api' => \App\Http\Middleware\CacheApiResponse::class,
        ]);
        $middleware->trustProxies(at: '*');
        $middleware->validateCsrfTokens(except: ['info']);
       $middleware->web(append: [
            SetLocale::class,
            LogSecurityEvents::class,
            SecurityHeaders::class,
       ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
