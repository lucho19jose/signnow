<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;

/**
 * Email Verification Controller
 *
 * Handles email verification and resending verification emails.
 */
class EmailVerificationController extends Controller
{
    /**
     * Verify a user's email address.
     *
     * Validates the verification link and marks the email as verified.
     *
     * @param string $id The user ID
     * @param string $hash The verification hash
     * @param Request $request
     * @return JsonResponse
     */
    public function verify($id, $hash, Request $request): JsonResponse
    {
        try {
            // Find user
            $user = User::findOrFail($id);

            // Verify hash
            if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_VERIFICATION_LINK',
                        'message' => 'The verification link is invalid.',
                        'details' => [],
                    ],
                ], 400);
            }

            // Check if email is already verified
            if ($user->hasVerifiedEmail()) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'ALREADY_VERIFIED',
                        'message' => 'Email address is already verified.',
                        'details' => [],
                    ],
                ], 400);
            }

            // Check if URL has expired
            if (!$request->hasValidSignature()) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'VERIFICATION_LINK_EXPIRED',
                        'message' => 'The verification link has expired.',
                        'details' => [],
                    ],
                ], 400);
            }

            // Mark email as verified
            if ($user->markEmailAsVerified()) {
                event(new Verified($user));

                // Log activity
                activity()
                    ->causedBy($user)
                    ->performedOn($user)
                    ->withProperties(['ip' => $request->ip()])
                    ->log('Email verified');
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'user' => $user->load('roles'),
                ],
                'message' => 'Email verified successfully.',
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'USER_NOT_FOUND',
                    'message' => 'User not found.',
                    'details' => [],
                ],
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'VERIFICATION_ERROR',
                    'message' => 'An error occurred during email verification.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Resend the email verification notification.
     *
     * Sends a new verification email to the user.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function resend(Request $request): JsonResponse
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

            // Get user
            $user = User::where('email', $request->email)->first();

            // Check if already verified
            if ($user->hasVerifiedEmail()) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'ALREADY_VERIFIED',
                        'message' => 'Email address is already verified.',
                        'details' => [],
                    ],
                ], 400);
            }

            // Send verification email
            $user->sendEmailVerificationNotification();

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties(['ip' => $request->ip()])
                ->log('Verification email resent');

            return response()->json([
                'success' => true,
                'data' => [
                    'email' => $user->email,
                ],
                'message' => 'Verification email sent successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'RESEND_ERROR',
                    'message' => 'An error occurred while resending the verification email.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }
}
