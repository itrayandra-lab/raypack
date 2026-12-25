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
        // Hanya huruf yang dipakai yang ditanam di PDF, supaya berkas ringan untuk dikirim ke customer.
        config(['dompdf.options.enable_font_subsetting' => true]);

        // Owner punya akses penuh ke semua gate/policy.
        Gate::before(fn ($user) => $user->hasRole('owner') ? true : null);
        // Hanya Owner (lewat before di atas): pengguna, hak akses, pengaturan, aktivitas.
        Gate::define('admin', fn () => false);
    }
}
