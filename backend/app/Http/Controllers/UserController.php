<?php

namespace App\Http\Controllers;

use App\Models\Signature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * User Controller
 *
 * Handles user profile management, password updates, and signature preferences.
 */
class UserController extends Controller
{
    /**
     * Get authenticated user profile.
     *
     * Returns the authenticated user's profile with signatures and teams.
     *
     * @return JsonResponse
     */
    public function profile(): JsonResponse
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

            $user->load([
                'signatures',
                'teams',
                'roles',
                'defaultSignature',
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'user' => $user,
                ],
                'message' => 'Profile retrieved successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'PROFILE_RETRIEVAL_FAILED',
                    'message' => 'Could not retrieve user profile.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Update authenticated user profile.
     *
     * Updates user profile information including name, email, phone, company, etc.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function updateProfile(Request $request): JsonResponse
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

            // Validate input
            $validator = Validator::make($request->all(), [
                'name' => ['sometimes', 'required', 'string', 'max:255'],
                'email' => ['sometimes', 'required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
                'phone' => ['nullable', 'string', 'max:20'],
                'company' => ['nullable', 'string', 'max:255'],
                'job_title' => ['nullable', 'string', 'max:255'],
                'timezone' => ['nullable', 'string', 'max:50'],
                'language' => ['nullable', 'string', 'max:10', 'in:en,es,fr,de,it,pt,ru,zh,ja'],
                'avatar_url' => ['nullable', 'string', 'url', 'max:500'],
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

            // Update user profile
            $user->update($request->only([
                'name',
                'email',
                'phone',
                'company',
                'job_title',
                'timezone',
                'language',
                'avatar_url',
            ]));

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties([
                    'ip' => $request->ip(),
                    'updated_fields' => array_keys($request->only([
                        'name', 'email', 'phone', 'company', 'job_title', 'timezone', 'language', 'avatar_url'
                    ])),
                ])
                ->log('User profile updated');

            $user->refresh();
            $user->load(['signatures', 'teams', 'roles']);

            return response()->json([
                'success' => true,
                'data' => [
                    'user' => $user,
                ],
                'message' => 'Profile updated successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'PROFILE_UPDATE_FAILED',
                    'message' => 'Could not update user profile.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Update user password.
     *
     * Changes the user's password after validating the current password.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function updatePassword(Request $request): JsonResponse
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

            // Validate input
            $validator = Validator::make($request->all(), [
                'current_password' => ['required', 'string'],
                'password' => [
                    'required',
                    'string',
                    'confirmed',
                    Password::min(config('auth.password.min_length', 8))
                        ->when(config('auth.password.require_uppercase', true), fn($rule) => $rule->mixedCase())
                        ->when(config('auth.password.require_numbers', true), fn($rule) => $rule->numbers())
                        ->when(config('auth.password.require_special_chars', true), fn($rule) => $rule->symbols())
                ],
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

            // Verify current password
            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_CURRENT_PASSWORD',
                        'message' => 'The current password is incorrect.',
                        'details' => [],
                    ],
                ], 422);
            }

            // Update password
            $user->update([
                'password' => Hash::make($request->password),
            ]);

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties(['ip' => $request->ip()])
                ->log('User password changed');

            return response()->json([
                'success' => true,
                'data' => [],
                'message' => 'Password updated successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'PASSWORD_UPDATE_FAILED',
                    'message' => 'Could not update password.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Set default signature.
     *
     * Sets a signature as the user's default signature.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function setDefaultSignature(Request $request): JsonResponse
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

            // Validate input
            $validator = Validator::make($request->all(), [
                'signature_id' => ['required', 'integer', 'exists:signatures,id'],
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

            // Find signature
            $signature = Signature::find($request->signature_id);

            // Verify signature belongs to user
            if ($signature->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => 'You do not have permission to set this signature as default.',
                        'details' => [],
                    ],
                ], 403);
            }

            // Set as default
            $signature->setAsDefault();

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($signature)
                ->withProperties(['ip' => $request->ip()])
                ->log('Default signature updated');

            $user->refresh();
            $user->load(['signatures', 'defaultSignature']);

            return response()->json([
                'success' => true,
                'data' => [
                    'signature' => $signature,
                    'user' => $user,
                ],
                'message' => 'Default signature set successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DEFAULT_SIGNATURE_FAILED',
                    'message' => 'Could not set default signature.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }
}
