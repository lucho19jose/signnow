<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\DocumentService;
use App\Services\StorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    protected $documentService;
    protected $storageService;

    public function __construct(DocumentService $documentService, StorageService $storageService)
    {
        $this->documentService = $documentService;
        $this->storageService = $storageService;
    }

    /**
     * List all documents for the authenticated user
     */
    public function index(Request $request)
    {
        $query = Document::forUser(Auth::id())
            ->with(['signers', 'user'])
            ->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->has('status')) {
            $query->status($request->status);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'LIKE', "%{$search}%")
                  ->orWhere('reference', 'LIKE', "%{$search}%");
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $documents = $query->paginate($perPage);

        return $this->successResponse($documents);
    }

    /**
     * Upload and create a new document
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'mimes:pdf', 'max:52428800'], // 50MB max
            'title' => ['required', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'reference' => ['nullable', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        try {
            $document = $this->documentService->createDocument(
                $request->file('file'),
                $request->all(),
                Auth::user()
            );

            return $this->successResponse(
                $document->load('signers'),
                'Document uploaded successfully',
                201
            );

        } catch (\Exception $e) {
            return $this->errorResponse(
                'Failed to upload document: ' . $e->getMessage(),
                'UPLOAD_FAILED',
                500
            );
        }
    }

    /**
     * Get a specific document
     */
    public function show($id)
    {
        $document = Document::with(['signers', 'fields', 'events', 'user'])
            ->findOrFail($id);

        // Check authorization
        if ($document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this document');
        }

        return $this->successResponse($document);
    }

    /**
     * Update document
     */
    public function update(Request $request, $id)
    {
        $document = Document::findOrFail($id);

        if ($document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this document');
        }

        $validator = Validator::make($request->all(), [
            'title' => ['sometimes', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'reference' => ['nullable', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $document->update($request->only(['title', 'description', 'reference', 'expires_at']));

        return $this->successResponse($document->fresh(), 'Document updated successfully');
    }

    /**
     * Delete document
     */
    public function destroy($id)
    {
        $document = Document::findOrFail($id);

        if ($document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this document');
        }

        if ($document->status === 'completed') {
            return $this->errorResponse(
                'Cannot delete completed documents',
                'DELETE_FORBIDDEN',
                403
            );
        }

        $document->delete();

        return $this->successResponse(null, 'Document deleted successfully');
    }

    /**
     * Send document to signers
     */
    public function send($id)
    {
        $document = Document::with('signers')->findOrFail($id);

        if ($document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this document');
        }

        if ($document->status !== 'draft') {
            return $this->errorResponse(
                'Only draft documents can be sent',
                'INVALID_STATUS',
                400
            );
        }

        if ($document->signers->count() === 0) {
            return $this->errorResponse(
                'Document must have at least one signer',
                'NO_SIGNERS',
                400
            );
        }

        try {
            $this->documentService->sendDocument($document);

            return $this->successResponse(
                $document->fresh(),
                'Document sent successfully'
            );

        } catch (\Exception $e) {
            return $this->errorResponse(
                'Failed to send document: ' . $e->getMessage(),
                'SEND_FAILED',
                500
            );
        }
    }

    /**
     * Cancel document
     */
    public function cancel(Request $request, $id)
    {
        $document = Document::findOrFail($id);

        if ($document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this document');
        }

        if (!$document->canBeCancelled()) {
            return $this->errorResponse(
                'This document cannot be cancelled',
                'CANCEL_FORBIDDEN',
                400
            );
        }

        $document->cancel($request->input('reason'));

        return $this->successResponse($document->fresh(), 'Document cancelled successfully');
    }

    /**
     * Download document
     */
    public function download($id)
    {
        $document = Document::findOrFail($id);

        if ($document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this document');
        }

        try {
            $filePath = $this->storageService->getSignedUrl($document->file_path);

            return $this->successResponse([
                'download_url' => $filePath,
                'filename' => $document->original_filename,
            ]);

        } catch (\Exception $e) {
            return $this->errorResponse(
                'Failed to generate download link',
                'DOWNLOAD_FAILED',
                500
            );
        }
    }

    /**
     * Preview document
     */
    public function preview($id)
    {
        $document = Document::findOrFail($id);

        if ($document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this document');
        }

        try {
            $previewUrl = $this->storageService->getSignedUrl($document->file_path, 3600);

            return $this->successResponse([
                'preview_url' => $previewUrl,
            ]);

        } catch (\Exception $e) {
            return $this->errorResponse(
                'Failed to generate preview',
                'PREVIEW_FAILED',
                500
            );
        }
    }

    /**
     * Get audit trail
     */
    public function auditTrail($id)
    {
        $document = Document::with(['events.signer', 'events.user'])
            ->findOrFail($id);

        if ($document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this document');
        }

        return $this->successResponse($document->events);
    }

    /**
     * Send reminder to signers
     */
    public function remind($id)
    {
        $document = Document::with('signers')->findOrFail($id);

        if ($document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this document');
        }

        if (!$document->canBeSigned()) {
            return $this->errorResponse(
                'Cannot send reminder for this document',
                'REMIND_FORBIDDEN',
                400
            );
        }

        try {
            $this->documentService->sendReminders($document);

            return $this->successResponse(null, 'Reminders sent successfully');

        } catch (\Exception $e) {
            return $this->errorResponse(
                'Failed to send reminders',
                'REMIND_FAILED',
                500
            );
        }
    }

    /**
     * Duplicate document
     */
    public function duplicate($id)
    {
        $document = Document::findOrFail($id);

        if ($document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this document');
        }

        try {
            $newDocument = $this->documentService->duplicateDocument($document);

            return $this->successResponse(
                $newDocument,
                'Document duplicated successfully',
                201
            );

        } catch (\Exception $e) {
            return $this->errorResponse(
                'Failed to duplicate document',
                'DUPLICATE_FAILED',
                500
            );
        }
    }
}
