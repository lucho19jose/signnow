<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentSigner;
use App\Models\DocumentEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Signer Controller
 *
 * Handles document signer management including adding, updating, and removing signers.
 */
class SignerController extends Controller
{
    /**
     * Add signer to document.
     *
     * Creates a new signer for the specified document.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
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
                'document_id' => ['required', 'integer', 'exists:documents,id'],
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:20'],
                'company' => ['nullable', 'string', 'max:255'],
                'job_title' => ['nullable', 'string', 'max:255'],
                'role' => ['required', 'string', 'in:signer,approver,cc,viewer'],
                'order_index' => ['nullable', 'integer', 'min:0'],
                'signing_order' => ['nullable', 'string', 'in:sequential,parallel'],
                'personal_message' => ['nullable', 'string', 'max:1000'],
                'verification_method' => ['nullable', 'string', 'in:email,sms,none'],
                'require_authentication' => ['nullable', 'boolean'],
                'can_delegate' => ['nullable', 'boolean'],
                'can_reject' => ['nullable', 'boolean'],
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

            // Find document and verify ownership
            $document = Document::find($request->document_id);

            if (!$document) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'NOT_FOUND',
                        'message' => 'Document not found.',
                        'details' => [],
                    ],
                ], 404);
            }

            // Authorization check
            if ($document->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => 'You do not have permission to add signers to this document.',
                        'details' => [],
                    ],
                ], 403);
            }

            // Check if document is in draft status
            if (!$document->isDraft()) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_STATUS',
                        'message' => 'Signers can only be added to draft documents.',
                        'details' => ['status' => $document->status],
                    ],
                ], 422);
            }

            DB::beginTransaction();

            // Determine order index
            $orderIndex = $request->order_index;
            if (is_null($orderIndex)) {
                $orderIndex = $document->signers()->max('order_index') + 1;
            }

            // Create signer
            $signer = DocumentSigner::create([
                'uuid' => Str::uuid(),
                'document_id' => $document->id,
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'company' => $request->company,
                'job_title' => $request->job_title,
                'role' => $request->role,
                'order_index' => $orderIndex,
                'signing_order' => $request->signing_order ?? 'parallel',
                'status' => 'pending',
                'personal_message' => $request->personal_message,
                'verification_method' => $request->verification_method ?? 'email',
                'require_authentication' => $request->require_authentication ?? false,
                'can_delegate' => $request->can_delegate ?? false,
                'can_reject' => $request->can_reject ?? true,
            ]);

            // Create document event
            DocumentEvent::create([
                'document_id' => $document->id,
                'signer_id' => $signer->id,
                'user_id' => $user->id,
                'event_type' => 'signer_added',
                'description' => 'Signer added: ' . $signer->email,
                'metadata' => [
                    'signer_name' => $signer->name,
                    'signer_email' => $signer->email,
                    'role' => $signer->role,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($signer)
                ->withProperties([
                    'ip' => $request->ip(),
                    'document_id' => $document->id,
                    'signer_email' => $signer->email,
                ])
                ->log('Signer added to document');

            DB::commit();

            $signer->load('document');

            return response()->json([
                'success' => true,
                'data' => [
                    'signer' => $signer,
                ],
                'message' => 'Signer added successfully.',
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'SIGNER_ADD_FAILED',
                    'message' => 'Could not add signer.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Update signer details.
     *
     * Updates signer information.
     *
     * @param DocumentSigner $signer
     * @param Request $request
     * @return JsonResponse
     */
    public function update(DocumentSigner $signer, Request $request): JsonResponse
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

            // Authorization check
            if ($signer->document->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => 'You do not have permission to update this signer.',
                        'details' => [],
                    ],
                ], 403);
            }

            // Check if document is in draft status
            if (!$signer->document->isDraft()) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_STATUS',
                        'message' => 'Signers can only be updated in draft documents.',
                        'details' => ['status' => $signer->document->status],
                    ],
                ], 422);
            }

            // Validate input
            $validator = Validator::make($request->all(), [
                'name' => ['sometimes', 'required', 'string', 'max:255'],
                'email' => ['sometimes', 'required', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:20'],
                'company' => ['nullable', 'string', 'max:255'],
                'job_title' => ['nullable', 'string', 'max:255'],
                'role' => ['sometimes', 'required', 'string', 'in:signer,approver,cc,viewer'],
                'order_index' => ['nullable', 'integer', 'min:0'],
                'signing_order' => ['nullable', 'string', 'in:sequential,parallel'],
                'personal_message' => ['nullable', 'string', 'max:1000'],
                'verification_method' => ['nullable', 'string', 'in:email,sms,none'],
                'require_authentication' => ['nullable', 'boolean'],
                'can_delegate' => ['nullable', 'boolean'],
                'can_reject' => ['nullable', 'boolean'],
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

            DB::beginTransaction();

            // Update signer
            $signer->update($request->only([
                'name',
                'email',
                'phone',
                'company',
                'job_title',
                'role',
                'order_index',
                'signing_order',
                'personal_message',
                'verification_method',
                'require_authentication',
                'can_delegate',
                'can_reject',
            ]));

            // Create document event
            DocumentEvent::create([
                'document_id' => $signer->document_id,
                'signer_id' => $signer->id,
                'user_id' => $user->id,
                'event_type' => 'signer_updated',
                'description' => 'Signer updated: ' . $signer->email,
                'metadata' => $request->only([
                    'name', 'email', 'phone', 'company', 'job_title', 'role'
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($signer)
                ->withProperties([
                    'ip' => $request->ip(),
                    'document_id' => $signer->document_id,
                ])
                ->log('Signer updated');

            DB::commit();

            $signer->refresh();
            $signer->load('document');

            return response()->json([
                'success' => true,
                'data' => [
                    'signer' => $signer,
                ],
                'message' => 'Signer updated successfully.',
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'SIGNER_UPDATE_FAILED',
                    'message' => 'Could not update signer.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Remove signer from document.
     *
     * Deletes the signer from the document.
     *
     * @param DocumentSigner $signer
     * @return JsonResponse
     */
    public function destroy(DocumentSigner $signer): JsonResponse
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

            // Authorization check
            if ($signer->document->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => 'You do not have permission to remove this signer.',
                        'details' => [],
                    ],
                ], 403);
            }

            // Check if document is in draft status
            if (!$signer->document->isDraft()) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_STATUS',
                        'message' => 'Signers can only be removed from draft documents.',
                        'details' => ['status' => $signer->document->status],
                    ],
                ], 422);
            }

            DB::beginTransaction();

            $documentId = $signer->document_id;
            $signerEmail = $signer->email;

            // Create document event before deletion
            DocumentEvent::create([
                'document_id' => $documentId,
                'user_id' => $user->id,
                'event_type' => 'signer_removed',
                'description' => 'Signer removed: ' . $signerEmail,
                'metadata' => [
                    'signer_name' => $signer->name,
                    'signer_email' => $signerEmail,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'created_at' => now(),
            ]);

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($signer)
                ->withProperties([
                    'ip' => request()->ip(),
                    'document_id' => $documentId,
                    'signer_email' => $signerEmail,
                ])
                ->log('Signer removed from document');

            // Delete signer
            $signer->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'data' => [],
                'message' => 'Signer removed successfully.',
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'SIGNER_REMOVE_FAILED',
                    'message' => 'Could not remove signer.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Resend signature request email.
     *
     * Sends a reminder email to the signer.
     *
     * @param DocumentSigner $signer
     * @return JsonResponse
     */
    public function resend(DocumentSigner $signer): JsonResponse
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

            // Authorization check
            if ($signer->document->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => 'You do not have permission to resend to this signer.',
                        'details' => [],
                    ],
                ], 403);
            }

            // Check if signer is pending
            if ($signer->status !== 'pending' && $signer->status !== 'viewed') {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_SIGNER_STATUS',
                        'message' => 'Signature request can only be resent to pending or viewed signers.',
                        'details' => ['status' => $signer->status],
                    ],
                ], 422);
            }

            DB::beginTransaction();

            // Create document event
            DocumentEvent::create([
                'document_id' => $signer->document_id,
                'signer_id' => $signer->id,
                'user_id' => $user->id,
                'event_type' => 'reminder_sent',
                'description' => 'Reminder sent to ' . $signer->email,
                'metadata' => [
                    'signer_name' => $signer->name,
                    'signer_email' => $signer->email,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'created_at' => now(),
            ]);

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($signer)
                ->withProperties([
                    'ip' => request()->ip(),
                    'document_id' => $signer->document_id,
                    'signer_email' => $signer->email,
                ])
                ->log('Reminder sent to signer');

            // Note: In production, queue email notification here

            DB::commit();

            return response()->json([
                'success' => true,
                'data' => [
                    'signer' => $signer,
                ],
                'message' => 'Signature request resent successfully.',
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'RESEND_FAILED',
                    'message' => 'Could not resend signature request.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }
}
