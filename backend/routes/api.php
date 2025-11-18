<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\SignerController;
use App\Http\Controllers\SignatureController;
use App\Http\Controllers\UserController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/password/email', [PasswordResetController::class, 'sendResetLink']);
    Route::post('/password/reset', [PasswordResetController::class, 'reset']);

    // Email verification
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->name('verification.verify');
    Route::post('/email/resend', [EmailVerificationController::class, 'resend']);
});

// Protected routes
Route::middleware('auth.jwt')->group(function () {
    // Auth endpoints
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
        Route::get('/me', [AuthController::class, 'me']);
    });

    // User profile
    Route::prefix('user')->group(function () {
        Route::get('/profile', [UserController::class, 'profile']);
        Route::put('/profile', [UserController::class, 'updateProfile']);
        Route::put('/password', [UserController::class, 'updatePassword']);
        Route::post('/signature/default', [UserController::class, 'setDefaultSignature']);
    });

    // Documents
    Route::prefix('documents')->group(function () {
        Route::get('/', [DocumentController::class, 'index']);
        Route::post('/', [DocumentController::class, 'store']);
        Route::get('/{document}', [DocumentController::class, 'show']);
        Route::put('/{document}', [DocumentController::class, 'update']);
        Route::delete('/{document}', [DocumentController::class, 'destroy']);
        Route::post('/{document}/send', [DocumentController::class, 'send']);
        Route::post('/{document}/cancel', [DocumentController::class, 'cancel']);
        Route::get('/{document}/download', [DocumentController::class, 'download']);
        Route::get('/{document}/events', [DocumentController::class, 'events']);
    });

    // Signers
    Route::prefix('signers')->group(function () {
        Route::post('/', [SignerController::class, 'store']);
        Route::put('/{signer}', [SignerController::class, 'update']);
        Route::delete('/{signer}', [SignerController::class, 'destroy']);
        Route::post('/{signer}/resend', [SignerController::class, 'resend']);
    });

    // Dashboard stats
    Route::get('/dashboard/stats', [DocumentController::class, 'stats']);
});

// Public signature endpoints (accessed via token)
Route::prefix('sign')->group(function () {
    Route::get('/{token}', [SignatureController::class, 'show']);
    Route::post('/{token}', [SignatureController::class, 'sign']);
    Route::get('/{token}/document', [SignatureController::class, 'document']);
});

// Health check
Route::get('/health', function () {
    return response()->json(['status' => 'ok', 'timestamp' => now()]);
});
