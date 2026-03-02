<?php

use App\Http\Controllers\Api\CategoryProductController;
use App\Http\Controllers\Api\GoogleSheetController;
use App\Http\Middleware\ApiKeyMiddleware;
use Illuminate\Support\Facades\Route;

// Route::get('/list-po', [GoogleSheetController::class, 'listPo']);

Route::group(['middleware' => ApiKeyMiddleware::class], function () {
    Route::get('/category-products', [CategoryProductController::class, 'index']);
});