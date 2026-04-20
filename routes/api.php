<?php

use App\Http\Controllers\Api\SampleRequestController;
use App\Http\Controllers\Api\CategoryProductController;
use App\Http\Controllers\Api\CustomAiController as ApiCustomAiController;
use App\Http\Controllers\Api\FormulationController;
use App\Http\Controllers\Api\FormulaSpecificationController;
use App\Http\Controllers\Api\Messaging\ConversationController as MsgConversationController;
use App\Http\Controllers\Api\Messaging\MessageController as MsgMessageController;
use App\Http\Controllers\Api\Messaging\ParticipantController as MsgParticipantController;
use App\Http\Controllers\Api\ProcedureController;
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

    // Sample Request API Routes
    Route::get('/sample-requests', [SampleRequestController::class, 'index']);
    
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

    // Procedure API Routes
    Route::get('/procedures', [ProcedureController::class, 'index']);
    Route::get('/procedures/by-formula/{formulaId}', [ProcedureController::class, 'byFormula']);
    Route::get('/procedures/{id}', [ProcedureController::class, 'show']);

    // Formula Specification API Routes
    Route::get('/specifications', [FormulaSpecificationController::class, 'index']);
    Route::get('/specifications/{id}', [FormulaSpecificationController::class, 'show']);
    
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

// ── Messaging API (auth:sanctum) ──────────────────────────────────────────────
Route::middleware('auth:sanctum')->prefix('messaging')->name('messaging.')->group(function () {

    // Conversations
    Route::get   ('conversations',                  [MsgConversationController::class, 'index']);
    Route::post  ('conversations',                  [MsgConversationController::class, 'store']);
    Route::get   ('conversations/context',          [MsgConversationController::class, 'findOrCreateContext']);
    Route::get   ('conversations/{id}',             [MsgConversationController::class, 'show']);
    Route::put   ('conversations/{id}/color',       [MsgConversationController::class, 'updateColor']);
    Route::put   ('conversations/{id}/pin',         [MsgConversationController::class, 'pin']);
    Route::delete('conversations/{id}',             [MsgConversationController::class, 'destroy']);

    // Participants
    Route::post  ('conversations/{id}/participants',                        [MsgParticipantController::class, 'store']);
    Route::delete('conversations/{id}/participants/{type}/{participantId}', [MsgParticipantController::class, 'destroy']);

    // Messages
    Route::get   ('conversations/{convId}/messages',        [MsgMessageController::class, 'index']);
    Route::post  ('conversations/{convId}/messages',        [MsgMessageController::class, 'store']);
    Route::get   ('conversations/{convId}/messages/pinned', [MsgMessageController::class, 'pinned']);
    Route::put   ('messages/{id}',                          [MsgMessageController::class, 'update']);
    Route::delete('messages/{id}',                          [MsgMessageController::class, 'destroy']);
    Route::put   ('messages/{id}/color',                    [MsgMessageController::class, 'updateColor']);
    Route::put   ('messages/{id}/pin',                      [MsgMessageController::class, 'pin']);
    Route::post  ('messages/{id}/read',                     [MsgMessageController::class, 'markRead']);
    Route::get   ('messages/{id}/reads',                    [MsgMessageController::class, 'reads']);
});