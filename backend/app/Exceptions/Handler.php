<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\JWTException;

/**
 * Global Exception Handler.
 *
 * This handler provides consistent JSON responses for API requests and
 * handles common exceptions like JWT errors, validation failures, and
 * authorization issues.
 */
class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // Handle JWT Token Expired Exception
        $this->renderable(function (TokenExpiredException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token has expired',
                    'error' => 'token_expired',
                ], 401);
            }
        });

        // Handle JWT Token Invalid Exception
        $this->renderable(function (TokenInvalidException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token is invalid',
                    'error' => 'token_invalid',
                ], 401);
            }
        });

        // Handle JWT General Exception
        $this->renderable(function (JWTException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token is missing or malformed',
                    'error' => 'token_absent',
                ], 401);
            }
        });

        // Handle Authentication Exception
        $this->renderable(function (AuthenticationException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated',
                    'error' => 'unauthenticated',
                ], 401);
            }
        });

        // Handle Authorization Exception
        $this->renderable(function (AuthorizationException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'Unauthorized',
                    'error' => 'unauthorized',
                ], 403);
            }
        });

        // Handle Model Not Found Exception
        $this->renderable(function (ModelNotFoundException $e, $request) {
            if ($request->expectsJson()) {
                $modelName = class_basename($e->getModel());

                return response()->json([
                    'success' => false,
                    'message' => "{$modelName} not found",
                    'error' => 'not_found',
                ], 404);
            }
        });

        // Handle Not Found HTTP Exception
        $this->renderable(function (NotFoundHttpException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Resource not found',
                    'error' => 'not_found',
                ], 404);
            }
        });

        // Handle Validation Exception
        $this->renderable(function (ValidationException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'error' => 'validation_error',
                    'errors' => $e->errors(),
                ], 422);
            }
        });
    }
}
