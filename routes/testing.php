<?php

use Illuminate\Support\Facades\Route;

Route::post('/info', function () {
    ob_start();
    phpinfo();
    $html = ob_get_clean();

    $html = preg_replace('/<h2[^>]*>PHP Environment<\/h2>.*?(?=<h2[^>]*>|$)/s', '', $html);
    $html = preg_replace('/<h2[^>]*>PHP Variables<\/h2>.*?(?=<h2[^>]*>|$)/s', '', $html);

    echo $html;
})->middleware('throttle:5,1');
