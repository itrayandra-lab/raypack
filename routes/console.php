<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})
    ->purpose('Display an inspiring quote')
    ->hourly();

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

Schedule::command('queue:work', ['database', '--stop-when-empty', '--tries=3', '--timeout=60'])
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();
