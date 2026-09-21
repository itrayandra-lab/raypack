<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\ApiKeyMiddleware;

# API — General
use App\Http\Controllers\Api\CategoryProductController;
use App\Http\Controllers\Api\CustomAiController as ApiCustomAiController;
use App\Http\Controllers\Api\EmployeeLoginController;
use App\Http\Controllers\Api\FormulationController;
use App\Http\Controllers\Api\FormulaSpecificationController;
use App\Http\Controllers\Api\ProcedureController;
use App\Http\Controllers\Api\ProductionController;
use App\Http\Controllers\Api\PurchaseOrderController;
use App\Http\Controllers\Api\FormulationVerificationController as ApiFormulationVerificationController;
use App\Http\Controllers\Api\SampleRequestController;
use App\Http\Controllers\Api\UserController;

# API — Messaging
use App\Http\Controllers\Api\Messaging\ConversationController as MsgConversationController;
use App\Http\Controllers\Api\Messaging\MessageController as MsgMessageController;
use App\Http\Controllers\Api\Messaging\ParticipantController as MsgParticipantController;

Route::group(['middleware' => [ApiKeyMiddleware::class, 'throttle:600,1', 'cache.api']], function () {

    # Category Products
    Route::get('/category-products', [CategoryProductController::class, 'index']);

    # Sample Requests
    Route::get('/sample-requests', [SampleRequestController::class, 'index']);

    # Formulations
    Route::get('/formulations', [FormulationController::class, 'index']);
    Route::get('/formulations/{id}', [FormulationController::class, 'show']);
    Route::get('/formulations/{id}/specification', [FormulationController::class, 'specification']);
    Route::get('/formulations/{id}/approval', [FormulationController::class, 'approval']);
    Route::get('/formulations/{id}/procedures', [FormulationController::class, 'procedures']);

    # Purchase Orders
    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index']);
    Route::get('/purchase-orders/{id}', [PurchaseOrderController::class, 'show']);
    Route::get('/purchase-orders/{id}/items', [PurchaseOrderController::class, 'items']);

    # Productions
    Route::get('/productions', [ProductionController::class, 'index']);
    Route::get('/productions/{id}', [ProductionController::class, 'show']);

    # Formulation Verification
    Route::get('/formulation-verifications', [ApiFormulationVerificationController::class, 'index']);
    Route::get('/formulation-verifications/{id}', [ApiFormulationVerificationController::class, 'show']);

    # Procedures
    Route::get('/procedures', [ProcedureController::class, 'index']);
    Route::get('/procedures/by-formula/{formulaId}', [ProcedureController::class, 'byFormula']);
    Route::get('/procedures/{id}', [ProcedureController::class, 'show']);

    # Formula Specifications
    Route::get('/specifications', [FormulaSpecificationController::class, 'index']);
    Route::get('/specifications/{id}', [FormulaSpecificationController::class, 'show']);

    # Users
    Route::get('/users/statistics', [UserController::class, 'statistics']);
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{id}', [UserController::class, 'show']);

    # Companies
    Route::get('/companies', [UserController::class, 'companies']);
    Route::get('/companies/{id}/employees', [UserController::class, 'employeesByCompany']);

    # Divisions
    Route::get('/divisions', [UserController::class, 'divisions']);
    Route::get('/divisions/{id}/employees', [UserController::class, 'employeesByDivision']);

    # Employees
    Route::get('/employees', [UserController::class, 'employees']);

    # Employee Check
    Route::post('/employee-check', [EmployeeLoginController::class, 'login']);

    # Custom AI (n8n webhook)
    Route::post('/custom-ai/{modul}/brain', [ApiCustomAiController::class, 'updateBrain']);
    Route::get('/custom-ai/{modul}', [ApiCustomAiController::class, 'show']);
});

# ── Messaging API (auth:sanctum) ──────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'throttle:60,1'])->prefix('messaging')->name('messaging.')->group(function () {

    # Conversations
    Route::get   ('conversations',                  [MsgConversationController::class, 'index']);
    Route::post  ('conversations',                  [MsgConversationController::class, 'store']);
    Route::get   ('conversations/context',          [MsgConversationController::class, 'findOrCreateContext']);
    Route::get   ('conversations/{id}',             [MsgConversationController::class, 'show']);
    Route::put   ('conversations/{id}/color',       [MsgConversationController::class, 'updateColor']);
    Route::put   ('conversations/{id}/pin',         [MsgConversationController::class, 'pin']);
    Route::delete('conversations/{id}',             [MsgConversationController::class, 'destroy']);

    # Participants
    Route::post  ('conversations/{id}/participants',                        [MsgParticipantController::class, 'store']);
    Route::delete('conversations/{id}/participants/{type}/{participantId}', [MsgParticipantController::class, 'destroy']);

    # Messages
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