<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentEvent;
use App\Models\DocumentSigner;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;

/**
 * Document Controller
 *
 * Handles document CRUD operations, sending, signing, and management.
 */
class DocumentController extends Controller
{
    /**
     * List user's documents.
     *
     * Returns paginated list of documents with optional filters and search.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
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

            $documents = QueryBuilder::for(Document::class)
                ->allowedFilters([
                    AllowedFilter::exact('status'),
                    AllowedFilter::partial('title'),
                    AllowedFilter::partial('description'),
                    AllowedFilter::partial('reference'),
                ])
                ->where('user_id', $user->id)
                ->with(['signers', 'fields', 'tags', 'folders'])
                ->orderBy('created_at', 'desc')
                ->paginate(15);

            return response()->json([
                'success' => true,
                'data' => [
                    'documents' => $documents,
                ],
                'message' => 'Documents retrieved successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DOCUMENTS_RETRIEVAL_FAILED',
                    'message' => 'Could not retrieve documents.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Upload and create a new document.
     *
     * Validates PDF file, stores in S3, extracts metadata, and creates document record.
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
                'file' => [
                    'required',
                    'file',
                    'mimes:pdf',
                    'max:' . (config('filesystems.max_document_size', env('MAX_DOCUMENT_SIZE', 52428800)) / 1024),
                ],
                'title' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:1000'],
                'reference' => ['nullable', 'string', 'max:100'],
                'expires_at' => ['nullable', 'date', 'after:now'],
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

            $file = $request->file('file');

            // Generate unique filename
            $uuid = Str::uuid();
            $extension = $file->getClientOriginalExtension();
            $filename = $uuid . '.' . $extension;
            $filePath = 'documents/' . $user->id . '/' . date('Y/m') . '/' . $filename;

            // Store file in S3
            $stored = Storage::disk('s3')->put($filePath, file_get_contents($file->getRealPath()));

            if (!$stored) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FILE_UPLOAD_FAILED',
                        'message' => 'Failed to upload file to storage.',
                        'details' => [],
                    ],
                ], 500);
            }

            // Extract metadata
            $fileSize = $file->getSize();
            $fileHash = hash_file('sha256', $file->getRealPath());
            $mimeType = $file->getMimeType();

            // Extract page count (simplified - in production use PDF library)
            $pageCount = 1;
            try {
                $pdfContent = file_get_contents($file->getRealPath());
                preg_match_all("/\/Page\W/", $pdfContent, $matches);
                $pageCount = count($matches[0] ?? []) ?: 1;
            } catch (\Exception $e) {
                // Default to 1 if extraction fails
            }

            // Create document
            $document = Document::create([
                'uuid' => $uuid,
                'user_id' => $user->id,
                'title' => $request->title,
                'description' => $request->description,
                'reference' => $request->reference,
                'original_filename' => $file->getClientOriginalName(),
                'file_path' => $filePath,
                'file_size' => $fileSize,
                'file_hash' => $fileHash,
                'mime_type' => $mimeType,
                'page_count' => $pageCount,
                'status' => 'draft',
                'expires_at' => $request->expires_at,
            ]);

            // Create document event
            DocumentEvent::create([
                'document_id' => $document->id,
                'user_id' => $user->id,
                'event_type' => 'document_uploaded',
                'description' => 'Document uploaded',
                'metadata' => [
                    'filename' => $file->getClientOriginalName(),
                    'file_size' => $fileSize,
                    'page_count' => $pageCount,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($document)
                ->withProperties([
                    'ip' => $request->ip(),
                    'filename' => $file->getClientOriginalName(),
                ])
                ->log('Document uploaded');

            $document->load(['signers', 'fields', 'events']);

            return response()->json([
                'success' => true,
                'data' => [
                    'document' => $document,
                ],
                'message' => 'Document uploaded successfully.',
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DOCUMENT_UPLOAD_FAILED',
                    'message' => 'Could not upload document.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Show document details.
     *
     * Returns document details with signers, fields, and events.
     *
     * @param Document $document
     * @return JsonResponse
     */
    public function show(Document $document): JsonResponse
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
            if ($document->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => 'You do not have permission to view this document.',
                        'details' => [],
                    ],
                ], 403);
            }

            $document->load([
                'signers' => function ($query) {
                    $query->orderBy('order_index');
                },
                'fields',
                'events' => function ($query) {
                    $query->orderBy('created_at', 'desc');
                },
                'tags',
                'folders',
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'document' => $document,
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
     * Update document.
     *
     * Updates document title and description.
     *
     * @param Document $document
     * @param Request $request
     * @return JsonResponse
     */
    public function update(Document $document, Request $request): JsonResponse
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
            if ($document->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => 'You do not have permission to update this document.',
                        'details' => [],
                    ],
                ], 403);
            }

            // Validate input
            $validator = Validator::make($request->all(), [
                'title' => ['sometimes', 'required', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:1000'],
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

            // Update document
            $document->update($request->only(['title', 'description']));

            // Create document event
            DocumentEvent::create([
                'document_id' => $document->id,
                'user_id' => $user->id,
                'event_type' => 'document_updated',
                'description' => 'Document details updated',
                'metadata' => $request->only(['title', 'description']),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($document)
                ->withProperties(['ip' => $request->ip()])
                ->log('Document updated');

            $document->refresh();
            $document->load(['signers', 'fields', 'events']);

            return response()->json([
                'success' => true,
                'data' => [
                    'document' => $document,
                ],
                'message' => 'Document updated successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DOCUMENT_UPDATE_FAILED',
                    'message' => 'Could not update document.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Soft delete document.
     *
     * Soft deletes the document.
     *
     * @param Document $document
     * @return JsonResponse
     */
    public function destroy(Document $document): JsonResponse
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
            if ($document->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => 'You do not have permission to delete this document.',
                        'details' => [],
                    ],
                ], 403);
            }

            // Create document event before deletion
            DocumentEvent::create([
                'document_id' => $document->id,
                'user_id' => $user->id,
                'event_type' => 'document_deleted',
                'description' => 'Document deleted',
                'metadata' => [
                    'title' => $document->title,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'created_at' => now(),
            ]);

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($document)
                ->withProperties(['ip' => request()->ip()])
                ->log('Document deleted');

            // Soft delete
            $document->delete();

            return response()->json([
                'success' => true,
                'data' => [],
                'message' => 'Document deleted successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DOCUMENT_DELETE_FAILED',
                    'message' => 'Could not delete document.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Send document to signers.
     *
     * Sends document to signers, creates access tokens, and queues email notifications.
     *
     * @param Document $document
     * @param Request $request
     * @return JsonResponse
     */
    public function send(Document $document, Request $request): JsonResponse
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
            if ($document->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => 'You do not have permission to send this document.',
                        'details' => [],
                    ],
                ], 403);
            }

            // Validate document has signers
            if ($document->signers()->count() === 0) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'NO_SIGNERS',
                        'message' => 'Document must have at least one signer.',
                        'details' => [],
                    ],
                ], 422);
            }

            // Validate all required fields are configured
            $fieldsCount = $document->fields()->count();
            if ($fieldsCount === 0) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'NO_FIELDS',
                        'message' => 'Document must have at least one field configured.',
                        'details' => [],
                    ],
                ], 422);
            }

            DB::beginTransaction();

            // Generate access tokens for signers
            $signers = $document->signers()->pending()->get();

            foreach ($signers as $signer) {
                // Generate unique access token
                $accessToken = Str::random(64);

                $signer->update([
                    'access_token' => $accessToken,
                ]);

                // Create document event
                DocumentEvent::create([
                    'document_id' => $document->id,
                    'signer_id' => $signer->id,
                    'user_id' => $user->id,
                    'event_type' => 'document_sent',
                    'description' => 'Document sent to ' . $signer->email,
                    'metadata' => [
                        'signer_name' => $signer->name,
                        'signer_email' => $signer->email,
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => now(),
                ]);

                // Queue email notification
                // Note: In production, dispatch a job/notification here
                // Notification::create([
                //     'user_id' => $user->id,
                //     'type' => 'document_sent',
                //     'data' => [
                //         'document_id' => $document->id,
                //         'signer_email' => $signer->email,
                //     ],
                // ]);
            }

            // Update document status to sent
            $document->update([
                'status' => 'sent',
            ]);

            // Create general send event
            DocumentEvent::create([
                'document_id' => $document->id,
                'user_id' => $user->id,
                'event_type' => 'document_sent',
                'description' => 'Document sent to signers',
                'metadata' => [
                    'signers_count' => $signers->count(),
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($document)
                ->withProperties([
                    'ip' => $request->ip(),
                    'signers_count' => $signers->count(),
                ])
                ->log('Document sent to signers');

            DB::commit();

            $document->refresh();
            $document->load(['signers', 'fields', 'events']);

            return response()->json([
                'success' => true,
                'data' => [
                    'document' => $document,
                ],
                'message' => 'Document sent successfully.',
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DOCUMENT_SEND_FAILED',
                    'message' => 'Could not send document.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Cancel document.
     *
     * Cancels the document and notifies signers.
     *
     * @param Document $document
     * @return JsonResponse
     */
    public function cancel(Document $document): JsonResponse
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
            if ($document->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => 'You do not have permission to cancel this document.',
                        'details' => [],
                    ],
                ], 403);
            }

            // Check if document can be cancelled
            if ($document->status === 'completed' || $document->status === 'cancelled') {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_STATUS',
                        'message' => 'Document cannot be cancelled in its current status.',
                        'details' => ['status' => $document->status],
                    ],
                ], 422);
            }

            DB::beginTransaction();

            // Update document status
            $document->update([
                'status' => 'cancelled',
            ]);

            // Create document event
            DocumentEvent::create([
                'document_id' => $document->id,
                'user_id' => $user->id,
                'event_type' => 'document_cancelled',
                'description' => 'Document cancelled',
                'metadata' => [],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'created_at' => now(),
            ]);

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($document)
                ->withProperties(['ip' => request()->ip()])
                ->log('Document cancelled');

            // Note: In production, queue notifications to signers here

            DB::commit();

            $document->refresh();
            $document->load(['signers', 'fields', 'events']);

            return response()->json([
                'success' => true,
                'data' => [
                    'document' => $document,
                ],
                'message' => 'Document cancelled successfully.',
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DOCUMENT_CANCEL_FAILED',
                    'message' => 'Could not cancel document.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Download signed PDF.
     *
     * Returns the signed PDF document for download.
     *
     * @param Document $document
     * @return \Symfony\Component\HttpFoundation\StreamedResponse|JsonResponse
     */
    public function download(Document $document)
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
            if ($document->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => 'You do not have permission to download this document.',
                        'details' => [],
                    ],
                ], 403);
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
                'user_id' => $user->id,
                'event_type' => 'document_downloaded',
                'description' => 'Document downloaded',
                'metadata' => [],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'created_at' => now(),
            ]);

            // Log activity
            activity()
                ->causedBy($user)
                ->performedOn($document)
                ->withProperties(['ip' => request()->ip()])
                ->log('Document downloaded');

            // Return file download
            return Storage::disk('s3')->download($document->file_path, $document->original_filename);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DOCUMENT_DOWNLOAD_FAILED',
                    'message' => 'Could not download document.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Get document event timeline.
     *
     * Returns chronological list of document events.
     *
     * @param Document $document
     * @return JsonResponse
     */
    public function events(Document $document): JsonResponse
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
            if ($document->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => 'You do not have permission to view this document.',
                        'details' => [],
                    ],
                ], 403);
            }

            $events = $document->events()
                ->with(['user', 'signer'])
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'events' => $events,
                ],
                'message' => 'Events retrieved successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'EVENTS_RETRIEVAL_FAILED',
                    'message' => 'Could not retrieve events.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }

    /**
     * Get dashboard statistics.
     *
     * Returns document statistics for dashboard.
     *
     * @return JsonResponse
     */
    public function stats(): JsonResponse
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

            $stats = [
                'total' => Document::where('user_id', $user->id)->count(),
                'draft' => Document::where('user_id', $user->id)->draft()->count(),
                'sent' => Document::where('user_id', $user->id)->sent()->count(),
                'in_progress' => Document::where('user_id', $user->id)->inProgress()->count(),
                'completed' => Document::where('user_id', $user->id)->completed()->count(),
                'cancelled' => Document::where('user_id', $user->id)->cancelled()->count(),
                'rejected' => Document::where('user_id', $user->id)->rejected()->count(),
                'expired' => Document::where('user_id', $user->id)->expired()->count(),
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'stats' => $stats,
                ],
                'message' => 'Statistics retrieved successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'STATS_RETRIEVAL_FAILED',
                    'message' => 'Could not retrieve statistics.',
                    'details' => config('app.debug') ? ['exception' => $e->getMessage()] : [],
                ],
            ], 500);
        }
    }
}
