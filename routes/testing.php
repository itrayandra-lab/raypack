<?php

use Illuminate\Support\Facades\Route;

Route::post('/info', function () {
    phpinfo(77);
})->middleware('throttle:5,1');
