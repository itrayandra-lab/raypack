<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})
    ->purpose('Display an inspiring quote');

Artisan::command('migrate:fresh', function () {
    $this->error('Perintah migrate:fresh dilarang. Perintah ini berbahaya dan dapat menyebabkan kehilangan data.');

    return 1;
})->purpose('Disabled globally');

Artisan::command('migrate:reset', function () {
    $this->error('Perintah migrate:reset dilarang. Perintah ini berbahaya dan dapat menyebabkan kehilangan data.');

    return 1;
})->purpose('Disabled globally');

Artisan::command('migrate:rollback', function () {
    $this->error('Perintah migrate:rollback dilarang. Perintah ini berbahaya dan dapat menyebabkan kehilangan data.');

    return 1;
})->purpose('Disabled globally');

Artisan::command('db:wipe', function () {
    $this->error('Perintah db:wipe dilarang. Perintah ini berbahaya dan dapat menyebabkan kehilangan data.');

    return 1;
})->purpose('Disabled globally');

Artisan::command('db:seed', function () {
    $this->error('Perintah db:seed dilarang. Perintah ini berbahaya dan dapat menyebabkan kehilangan data.');

    return 1;
})->purpose('Disabled globally');

// Setup awal: membuat role dan akun hanya jika belum ada user, jadi aman dijalankan ulang.
Artisan::command('raypack:install', function () {
    if (User::query()->exists()) {
        $this->info('Sudah ada user, tidak ada yang diubah.');

        return 0;
    }
    app(DatabaseSeeder::class)->run();
    $this->info('Role dan akun awal dibuat. Segera ganti password lewat menu Ganti Password.');

    return 0;
})->purpose('Buat role dan akun awal pada database kosong');

Schedule::command('queue:work', ['database', '--stop-when-empty', '--tries=3', '--timeout=60'])
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();
