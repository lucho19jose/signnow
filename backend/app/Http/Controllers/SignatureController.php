<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentSigner;
use App\Models\DocumentEvent;
use App\Models\DocumentFieldValue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/**
 * Signature Controller
 *
 * Handles public document signing interface via access tokens.
 * No authentication required - uses unique access tokens for security.
 */
class SignatureController extends Controller
{
    /**
     * Show document for signing.
     *
     * Returns document details for signing via public access token.
     * No authentication required.
     *
     * @param string $token
     * @return JsonResponse
     */
    public function show(string $token): JsonResponse
    {
        try {
            // Find signer by access token
            $signer = DocumentSigner::where('access_token', $token)->first();

            if (!$signer) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_TOKEN',
                        'message' => 'Invalid or expired signature link.',
                        'details' => [],
                    ],
                ], 404);
            }

            // Load document with relations
            $document = $signer->document()->with([
                'fields' => function ($query) use ($signer) {
                    $query->where('signer_id', $signer->id)
                        ->orWhereNull('signer_id')
                        ->orderBy('page_number')
                        ->orderBy('position_y');
                },
                'fields.values',
            ])->first();

            if (!$document) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'DOCUMENT_NOT_FOUND',
                        'message' => 'Document not found.',
                        'details' => [],
                    ],
                ], 404);
            }

            // Check if document is expired
            if ($document->isExpired()) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'DOCUMENT_EXPIRED',
                        'message' => 'This document has expired and can no longer be signed.',
                        'details' => ['expires_at' => $document->expires_at],
                    ],
                ], 410);
            }

            // Check if document is cancelled
            if ($document->status === 'cancelled') {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'DOCUMENT_CANCELLED',
                        'message' => 'This document has been cancelled.',
                        'details' => [],
                    ],
                ], 410);
            }

            // Check if signer has already signed
            if ($signer->hasSigned()) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'ALREADY_SIGNED',
                        'message' => 'You have already signed this document.',
                        'details' => ['signed_at' => $signer->signed_at],
                    ],
                ], 422);
            }

            // Check if signer has rejected
            if ($signer->hasRejected()) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'DOCUMENT_REJECTED',
                        'message' => 'You have rejected this document.',
                        'details' => ['rejection_reason' => $signer->rejection_reason],
                    ],
                ], 422);
            }

            // Update viewed status
            if (!$signer->hasViewed()) {
                DB::beginTransaction();

                $signer->update([
                    'status' => 'viewed',
                    'viewed_at' => now(),
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]);

                // Create document event
                DocumentEvent::create([
                    'document_id' => $document->id,
                    'signer_id' => $signer->id,
                    'event_type' => 'document_viewed',
                    'description' => 'Document viewed by ' . $signer->email,
                    'metadata' => [
                        'signer_name' => $signer->name,
                        'signer_email' => $signer->email,
                    ],
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                    'created_at' => now(),
                ]);

                // Update document status to in_progress if still sent
                if ($document->status === 'sent') {
                    $document->update(['status' => 'in_progress']);
                }

                DB::commit();
            }

            // Return sanitized document data
            $documentData = [
                'uuid' => $document->uuid,
                'title' => $document->title,
                'description' => $document->description,
                'page_count' => $document->page_count,
                'status' => $document->status,
                'expires_at' => $document->expires_at,
                'fields' => $document->fields,
            ];

            $signerData = [
                'uuid' => $signer->uuid,
                'name' => $signer->name,
                'email' => $signer->email,
                'role' => $signer->role,
                'personal_message' => $signer->personal_message,
                'can_reject' => $signer->can_reject,
                'verification_method' => $signer->verification_method,
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'document' => $documentData,
                    'signer' => $signerData,
                ],
                'message' => 'Document retrieved successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DOCUMENT_RETRIEVAL_FAILED',
                    'message' => 'Could not retrieve document.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Process signature submission.
     *
     * Handles signature submission via public access token.
     * No authentication required.
     *
     * @param string $token
     * @param Request $request
     * @return JsonResponse
     */
    public function sign(string $token, Request $request): JsonResponse
    {
        try {
            // Find signer by access token
            $signer = DocumentSigner::where('access_token', $token)->first();

            if (!$signer) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_TOKEN',
                        'message' => 'Invalid or expired signature link.',
                        'details' => [],
                    ],
                ], 404);
            }

            $document = $signer->document;

            if (!$document) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'DOCUMENT_NOT_FOUND',
                        'message' => 'Document not found.',
                        'details' => [],
                    ],
                ], 404);
            }

            // Validate document status
            if ($document->isExpired()) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'DOCUMENT_EXPIRED',
                        'message' => 'This document has expired and can no longer be signed.',
                        'details' => [],
                    ],
                ], 410);
            }

            if ($document->status === 'cancelled') {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'DOCUMENT_CANCELLED',
                        'message' => 'This document has been cancelled.',
                        'details' => [],
                    ],
                ], 410);
            }

            // Check signer status
            if ($signer->hasSigned()) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'ALREADY_SIGNED',
                        'message' => 'You have already signed this document.',
                        'details' => [],
                    ],
                ], 422);
            }

            if ($signer->hasRejected()) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'DOCUMENT_REJECTED',
                        'message' => 'You have already rejected this document.',
                        'details' => [],
                    ],
                ], 422);
            }

            // Validate input
            $validator = Validator::make($request->all(), [
                'action' => ['required', 'string', 'in:sign,reject'],
                'field_values' => ['required_if:action,sign', 'array'],
                'field_values.*.field_id' => ['required', 'integer', 'exists:document_fields,id'],
                'field_values.*.value' => ['required'],
                'rejection_reason' => ['required_if:action,reject', 'string', 'max:1000'],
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

            if ($request->action === 'reject') {
                // Handle rejection
                if (!$signer->can_reject) {
                    return response()->json([
                        'success' => false,
                        'error' => [
                            'code' => 'REJECTION_NOT_ALLOWED',
                            'message' => 'You do not have permission to reject this document.',
                            'details' => [],
                        ],
                    ], 403);
                }

                $signer->update([
                    'status' => 'rejected',
                    'rejection_reason' => $request->rejection_reason,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);

                // Update document status
                $document->update(['status' => 'rejected']);

                // Create document event
                DocumentEvent::create([
                    'document_id' => $document->id,
                    'signer_id' => $signer->id,
                    'event_type' => 'document_rejected',
                    'description' => 'Document rejected by ' . $signer->email,
                    'metadata' => [
                        'signer_name' => $signer->name,
                        'signer_email' => $signer->email,
                        'rejection_reason' => $request->rejection_reason,
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => now(),
                ]);

                DB::commit();

                return response()->json([
                    'success' => true,
                    'data' => [
                        'status' => 'rejected',
                    ],
                    'message' => 'Document rejected successfully.',
                ], 200);
            }

            // Handle signing
            // Save field values
            foreach ($request->field_values as $fieldValueData) {
                DocumentFieldValue::updateOrCreate(
                    [
                        'field_id' => $fieldValueData['field_id'],
                        'signer_id' => $signer->id,
                    ],
                    [
                        'value' => $fieldValueData['value'],
                        'signed_at' => now(),
                    ]
                );
            }

            // Update signer status
            $signer->update([
                'status' => 'signed',
                'signed_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // Create document event
            DocumentEvent::create([
                'document_id' => $document->id,
                'signer_id' => $signer->id,
                'event_type' => 'document_signed',
                'description' => 'Document signed by ' . $signer->email,
                'metadata' => [
                    'signer_name' => $signer->name,
                    'signer_email' => $signer->email,
                    'fields_count' => count($request->field_values),
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            // Check if all signers have signed
            $totalSigners = $document->signers()->signers()->count();
            $signedSigners = $document->signers()->signers()->signed()->count();

            if ($totalSigners === $signedSigners) {
                // All signers have signed - mark document as completed
                $document->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);

                // Create completion event
                DocumentEvent::create([
                    'document_id' => $document->id,
                    'event_type' => 'document_completed',
                    'description' => 'All signers have signed the document',
                    'metadata' => [
                        'total_signers' => $totalSigners,
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => now(),
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'data' => [
                    'status' => 'signed',
                    'document_status' => $document->status,
                ],
                'message' => 'Document signed successfully.',
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'SIGNATURE_FAILED',
                    'message' => 'Could not process signature.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * View PDF document.
     *
     * Returns PDF for viewing via public access token.
     * No authentication required.
     *
     * @param string $token
     * @return \Symfony\Component\HttpFoundation\StreamedResponse|JsonResponse
     */
    public function document(string $token)
    {
        try {
            // Find signer by access token
            $signer = DocumentSigner::where('access_token', $token)->first();

            if (!$signer) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_TOKEN',
                        'message' => 'Invalid or expired signature link.',
                        'details' => [],
                    ],
                ], 404);
            }

            $document = $signer->document;

            if (!$document) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'DOCUMENT_NOT_FOUND',
                        'message' => 'Document not found.',
                        'details' => [],
                    ],
                ], 404);
            }

            // Check if file exists
            if (!Storage::disk('s3')->exists($document->file_path)) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FILE_NOT_FOUND',
                        'message' => 'Document file not found.',
                        'details' => [],
                    ],
                ], 404);
            }

            // Create document event
            DocumentEvent::create([
                'document_id' => $document->id,
                'signer_id' => $signer->id,
                'event_type' => 'document_previewed',
                'description' => 'Document previewed by ' . $signer->email,
                'metadata' => [
                    'signer_name' => $signer->name,
                    'signer_email' => $signer->email,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'created_at' => now(),
            ]);

            // Return file for inline viewing
            return response()->stream(function () use ($document) {
                echo Storage::disk('s3')->get($document->file_path);
            }, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $document->original_filename . '"',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DOCUMENT_VIEW_FAILED',
                    'message' => 'Could not view document.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }
}
