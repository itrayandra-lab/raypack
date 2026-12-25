<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    // Sengaja tidak memakai RefreshDatabase: trait itu memanggil migrate:fresh, yang dinonaktifkan di routes/console.php.
    // Database sqlite :memory: dibuat baru untuk setiap test, jadi cukup jalankan migrate biasa.
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->artisan('migrate', ['--no-interaction' => true]);
    }
}
