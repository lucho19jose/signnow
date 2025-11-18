<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Support\Str;

/**
 * Password Reset Controller
 *
 * Handles password reset link generation and password reset functionality.
 */
class PasswordResetController extends Controller
{
    /**
     * Send a password reset link to the user's email.
     *
     * Generates a password reset token and sends an email with the reset link.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendResetLink(Request $request): JsonResponse
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'email' => ['required', 'email', 'exists:users,email'],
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

            // Get the user
            $user = User::where('email', $request->email)->first();

            // Send password reset link
            $status = Password::sendResetLink(
                $request->only('email')
            );

            if ($status === Password::RESET_LINK_SENT) {
                // Log activity
                activity()
                    ->causedBy($user)
                    ->performedOn($user)
                    ->withProperties(['ip' => $request->ip()])
                    ->log('Password reset link requested');

                return response()->json([
                    'success' => true,
                    'data' => [
                        'email' => $request->email,
                    ],
                    'message' => 'Password reset link sent to your email.',
                ], 200);
            }

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'RESET_LINK_FAILED',
                    'message' => 'Unable to send password reset link.',
                    'details' => ['status' => __($status)],
                ],
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'RESET_LINK_ERROR',
                    'message' => 'An error occurred while sending the reset link.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Reset the user's password using a reset token.
     *
     * Validates the reset token and updates the user's password.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function reset(Request $request): JsonResponse
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'token' => ['required', 'string'],
                'email' => ['required', 'email', 'exists:users,email'],
                'password' => [
                    'required',
                    'string',
                    'confirmed',
                    PasswordRule::min(config('auth.password.min_length', 8))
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

            // Attempt to reset password
            $status = Password::reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function (User $user, string $password) use ($request) {
                    $user->forceFill([
                        'password' => Hash::make($password),
                        'remember_token' => Str::random(60),
                    ])->save();

                    // Log activity
                    activity()
                        ->causedBy($user)
                        ->performedOn($user)
                        ->withProperties(['ip' => $request->ip()])
                        ->log('Password reset successfully');

                    event(new PasswordReset($user));
                }
            );

            if ($status === Password::PASSWORD_RESET) {
                return response()->json([
                    'success' => true,
                    'data' => [],
                    'message' => 'Password has been reset successfully.',
                ], 200);
            }

            // Determine error code based on status
            $errorCode = match($status) {
                Password::INVALID_TOKEN => 'INVALID_TOKEN',
                Password::INVALID_USER => 'INVALID_USER',
                default => 'RESET_FAILED',
            };

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => $errorCode,
                    'message' => __($status),
                    'details' => [],
                ],
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'RESET_ERROR',
                    'message' => 'An error occurred while resetting the password.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }
}
