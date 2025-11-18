<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\SignerController;
use App\Http\Controllers\Api\SignatureController;
use App\Http\Controllers\Api\TemplateController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\NotificationController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
    Route::post('verify-email/{token}', [AuthController::class, 'verifyEmail']);
    Route::post('resend-verification', [AuthController::class, 'resendVerification']);
});

// Public signing route
Route::get('sign/{token}', [SignatureController::class, 'showSigningPage']);
Route::post('sign/{token}', [SignatureController::class, 'sign']);

// Protected routes
Route::middleware(['api', 'jwt.auth'])->group(function () {
    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('me', [AuthController::class, 'updateProfile']);
        Route::put('me/password', [AuthController::class, 'changePassword']);
    });

    // Dashboard
    Route::get('dashboard/stats', [DashboardController::class, 'stats']);
    Route::get('dashboard/recent-documents', [DashboardController::class, 'recentDocuments']);
    Route::get('dashboard/activity', [DashboardController::class, 'activity']);

    // Documents
    Route::apiResource('documents', DocumentController::class);
    Route::prefix('documents/{document}')->group(function () {
        Route::post('send', [DocumentController::class, 'send']);
        Route::post('cancel', [DocumentController::class, 'cancel']);
        Route::post('download', [DocumentController::class, 'download']);
        Route::get('preview', [DocumentController::class, 'preview']);
        Route::get('audit-trail', [DocumentController::class, 'auditTrail']);
        Route::post('remind', [DocumentController::class, 'remind']);
        Route::post('duplicate', [DocumentController::class, 'duplicate']);
    });

    // Signers
    Route::apiResource('signers', SignerController::class);
    Route::post('signers/{signer}/remind', [SignerController::class, 'remind']);
    Route::get('signers/{signer}/status', [SignerController::class, 'status']);

    // Signatures
    Route::apiResource('signatures', SignatureController::class);
    Route::post('signatures/{signature}/set-default', [SignatureController::class, 'setDefault']);

    // Templates
    Route::apiResource('templates', TemplateController::class);
    Route::post('templates/{template}/use', [TemplateController::class, 'use']);
    Route::post('templates/{template}/duplicate', [TemplateController::class, 'duplicate']);

    // Notifications
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::delete('notifications/{notification}', [NotificationController::class, 'destroy']);

    // User management (admin only)
    Route::middleware('can:manage-users')->group(function () {
        Route::apiResource('users', UserController::class);
        Route::post('users/{user}/activate', [UserController::class, 'activate']);
        Route::post('users/{user}/deactivate', [UserController::class, 'deactivate']);
    });
});
