<?php

use App\Http\Controllers\Api\CategoryProductController;
use App\Http\Controllers\Api\FormulationController;
use App\Http\Controllers\Api\GoogleSheetController;
use App\Http\Middleware\ApiKeyMiddleware;
use Illuminate\Support\Facades\Route;

// Route::get('/list-po', [GoogleSheetController::class, 'listPo']);

Route::group(['middleware' => ApiKeyMiddleware::class], function () {
    Route::get('/category-products', [CategoryProductController::class, 'index']);
    
    // Formulation API Routes
    Route::get('/formulations', [FormulationController::class, 'index']);
    Route::get('/formulations/{id}', [FormulationController::class, 'show']);
    
    // Formulation Sub-Resources (terpisah)
    Route::get('/formulations/{id}/specification', [FormulationController::class, 'specification']);
    Route::get('/formulations/{id}/approval', [FormulationController::class, 'approval']);
    Route::get('/formulations/{id}/procedures', [FormulationController::class, 'procedures']);
});