<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;

/**
 * Authentication Controller
 *
 * Handles user registration, login, logout, token refresh, and user profile retrieval.
 */
class AuthController extends Controller
{
    /**
     * Register a new user.
     *
     * Creates a new user account with email verification and returns a JWT token.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function register(Request $request): JsonResponse
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
                'password' => [
                    'required',
                    'string',
                    'confirmed',
                    Password::min(config('auth.password.min_length', 8))
                        ->when(config('auth.password.require_uppercase', true), fn($rule) => $rule->mixedCase())
                        ->when(config('auth.password.require_numbers', true), fn($rule) => $rule->numbers())
                        ->when(config('auth.password.require_special_chars', true), fn($rule) => $rule->symbols())
                ],
                'phone' => ['nullable', 'string', 'max:20'],
                'company' => ['nullable', 'string', 'max:255'],
                'job_title' => ['nullable', 'string', 'max:255'],
                'timezone' => ['nullable', 'string', 'max:50'],
                'language' => ['nullable', 'string', 'max:10'],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => 'The given data was invalid.',
                        'details' => $validator->errors(),
                    ],
                ], 422);
            }

            // Create user
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->phone,
                'company' => $request->company,
                'job_title' => $request->job_title,
                'timezone' => $request->timezone ?? 'UTC',
                'language' => $request->language ?? 'en',
            ]);

            // Assign default role
            $user->assignRole('user');

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties(['ip' => $request->ip()])
                ->log('User registered');

            // Send verification email
            event(new Registered($user));

            // Generate JWT token
            $token = JWTAuth::fromUser($user);

            return response()->json([
                'success' => true,
                'data' => [
                    'user' => $user->load('roles'),
                    'token' => [
                        'access_token' => $token,
                        'token_type' => 'bearer',
                        'expires_in' => config('jwt.ttl', 60) * 60,
                    ],
                ],
                'message' => 'Registration successful. Please verify your email address.',
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'REGISTRATION_FAILED',
                    'message' => 'An error occurred during registration.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Authenticate a user and return a JWT token.
     *
     * Validates credentials, checks email verification, and updates last login.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function login(Request $request): JsonResponse
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => 'The given data was invalid.',
                        'details' => $validator->errors(),
                    ],
                ], 422);
            }

            $credentials = $request->only('email', 'password');

            // Attempt to authenticate
            if (!$token = JWTAuth::attempt($credentials)) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_CREDENTIALS',
                        'message' => 'Invalid email or password.',
                        'details' => [],
                    ],
                ], 401);
            }

            // Get authenticated user
            $user = User::where('email', $request->email)->first();

            // Check if email is verified
            if (!$user->hasVerifiedEmail()) {
                // Invalidate the token
                JWTAuth::setToken($token)->invalidate();

                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'EMAIL_NOT_VERIFIED',
                        'message' => 'Please verify your email address before logging in.',
                        'details' => ['email' => $user->email],
                    ],
                ], 403);
            }

            // Update last login
            $user->updateLastLogin();

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties(['ip' => $request->ip()])
                ->log('User logged in');

            return response()->json([
                'success' => true,
                'data' => [
                    'user' => $user->load('roles'),
                    'token' => [
                        'access_token' => $token,
                        'token_type' => 'bearer',
                        'expires_in' => config('jwt.ttl', 60) * 60,
                    ],
                ],
                'message' => 'Login successful.',
            ], 200);

        } catch (JWTException $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'TOKEN_CREATION_FAILED',
                    'message' => 'Could not create token.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'LOGIN_FAILED',
                    'message' => 'An error occurred during login.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Log out the authenticated user.
     *
     * Invalidates the current JWT token.
     *
     * @return JsonResponse
     */
    public function logout(): JsonResponse
    {
        try {
            $user = auth()->user();

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties(['ip' => request()->ip()])
                ->log('User logged out');

            // Invalidate token
            JWTAuth::invalidate(JWTAuth::getToken());

            return response()->json([
                'success' => true,
                'data' => [],
                'message' => 'Successfully logged out.',
            ], 200);

        } catch (JWTException $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'LOGOUT_FAILED',
                    'message' => 'Failed to invalidate token.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Refresh the JWT token.
     *
     * Returns a new JWT token.
     *
     * @return JsonResponse
     */
    public function refresh(): JsonResponse
    {
        try {
            $token = JWTAuth::refresh(JWTAuth::getToken());

            return response()->json([
                'success' => true,
                'data' => [
                    'token' => [
                        'access_token' => $token,
                        'token_type' => 'bearer',
                        'expires_in' => config('jwt.ttl', 60) * 60,
                    ],
                ],
                'message' => 'Token refreshed successfully.',
            ], 200);

        } catch (JWTException $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'TOKEN_REFRESH_FAILED',
                    'message' => 'Could not refresh token.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 401);
        }
    }

    /**
     * Get the authenticated user's profile.
     *
     * Returns the current user with their roles.
     *
     * @return JsonResponse
     */
    public function me(): JsonResponse
    {
        try {
            $user = auth()->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'UNAUTHORIZED',
                        'message' => 'User not authenticated.',
                        'details' => [],
                    ],
                ], 401);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'user' => $user->load('roles'),
                ],
                'message' => 'User retrieved successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'USER_RETRIEVAL_FAILED',
                    'message' => 'Could not retrieve user information.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }
}
