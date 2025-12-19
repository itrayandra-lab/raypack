<?php

use App\Http\Controllers\Api\CategoryProductController;
use App\Http\Middleware\ApiKeyMiddleware;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ApiKeyMiddleware::class], function () {
    Route::get('/category-products', [CategoryProductController::class, 'index']);
});