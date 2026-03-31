<?php

use App\Http\Controllers\Api\CategoryProductController;
use App\Http\Controllers\Api\CustomAiController as ApiCustomAiController;
use App\Http\Controllers\Api\FormulationController;
use App\Http\Controllers\Api\PurchaseOrderController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\GoogleSheetController;
use App\Http\Middleware\ApiKeyMiddleware;
use Illuminate\Support\Facades\Route;


Route::group(['middleware' => ApiKeyMiddleware::class], function () {
    // Test endpoint
    Route::get('/test', function() {
        return response()->json([
            'success' => true,
            'message' => 'API is working!',
            'timestamp' => now()
        ]);
    });
    
    Route::get('/category-products', [CategoryProductController::class, 'index']);
    
    // Formulation API Routes
    Route::get('/formulations', [FormulationController::class, 'index']);
    Route::get('/formulations/{id}', [FormulationController::class, 'show']);
    
    // Formulation Sub-Resources (terpisah)
    Route::get('/formulations/{id}/specification', [FormulationController::class, 'specification']);
    Route::get('/formulations/{id}/approval', [FormulationController::class, 'approval']);
    Route::get('/formulations/{id}/procedures', [FormulationController::class, 'procedures']);
    
    // Purchase Order API Routes
    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index']);
    Route::get('/purchase-orders/{id}', [PurchaseOrderController::class, 'show']);
    Route::get('/purchase-orders/{id}/items', [PurchaseOrderController::class, 'items']);
    
    // User Management API Routes
    Route::get('/users/statistics', [UserController::class, 'statistics']);
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{id}', [UserController::class, 'show']);
    
    // Company API Routes
    Route::get('/companies', [UserController::class, 'companies']);
    Route::get('/companies/{id}/employees', [UserController::class, 'employeesByCompany']);
    
    // Division API Routes
    Route::get('/divisions', [UserController::class, 'divisions']);
    Route::get('/divisions/{id}/employees', [UserController::class, 'employeesByDivision']);
    
    // Employee API Routes
    Route::get('/employees', [UserController::class, 'employees']);

    // Custom AI - untuk n8n webhook
    Route::post('/custom-ai/{modul}/brain', [ApiCustomAiController::class, 'updateBrain']);
    Route::get('/custom-ai/{modul}', [ApiCustomAiController::class, 'show']);
});