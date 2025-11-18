<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\SignerController;
use App\Http\Controllers\Api\SignatureController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\TemplateController;
use App\Http\Controllers\Api\HealthController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Health check endpoint (no prefix, no auth)
Route::get('/health', [HealthController::class, 'check']);

// Public routes
Route::prefix('v1')->group(function () {
    // Authentication
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    Route::get('/verify-email/{token}', [AuthController::class, 'verifyEmail']);

    // Public signing (with access token)
    Route::get('/sign/{token}', [SignatureController::class, 'getDocumentToSign']);
    Route::post('/sign/{token}', [SignatureController::class, 'signDocument']);
});

// Protected routes
Route::prefix('v1')->middleware(['jwt.auth'])->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
    Route::get('/me', [AuthController::class, 'me']);

    // User profile
    Route::get('/profile', [UserController::class, 'show']);
    Route::put('/profile', [UserController::class, 'update']);
    Route::post('/profile/signature', [UserController::class, 'updateSignature']);
    Route::post('/profile/avatar', [UserController::class, 'updateAvatar']);
    Route::put('/profile/password', [UserController::class, 'updatePassword']);

    // Documents
    Route::apiResource('documents', DocumentController::class);
    Route::post('/documents/{document}/send', [DocumentController::class, 'send']);
    Route::post('/documents/{document}/void', [DocumentController::class, 'void']);
    Route::post('/documents/{document}/download', [DocumentController::class, 'download']);
    Route::get('/documents/{document}/audit-trail', [DocumentController::class, 'auditTrail']);
    Route::get('/documents/{document}/events', [DocumentController::class, 'events']);

    // Document signers
    Route::get('/documents/{document}/signers', [SignerController::class, 'index']);
    Route::post('/documents/{document}/signers', [SignerController::class, 'store']);
    Route::put('/documents/{document}/signers/{signer}', [SignerController::class, 'update']);
    Route::delete('/documents/{document}/signers/{signer}', [SignerController::class, 'destroy']);
    Route::post('/documents/{document}/signers/{signer}/resend', [SignerController::class, 'resend']);

    // Templates
    Route::apiResource('templates', TemplateController::class);
    Route::post('/templates/{template}/use', [TemplateController::class, 'createFromTemplate']);

    // Dashboard & Statistics
    Route::get('/dashboard/stats', [UserController::class, 'dashboardStats']);
    Route::get('/dashboard/recent-documents', [UserController::class, 'recentDocuments']);
});
