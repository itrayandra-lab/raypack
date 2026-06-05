<?php

use Illuminate\Support\Facades\Route;

Route::post('/info', function () {
    phpinfo();
})->middleware('throttle:5,1');
