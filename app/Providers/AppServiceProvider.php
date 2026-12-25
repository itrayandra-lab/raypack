<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Owner punya akses penuh ke semua gate/policy.
        Gate::before(fn ($user) => $user->hasRole('owner') ? true : null);
    }
}
