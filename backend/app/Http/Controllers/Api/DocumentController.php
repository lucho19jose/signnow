<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentEvent;
use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class DocumentController extends Controller
{
    protected DocumentService $documentService;

    public function __construct(DocumentService $documentService)
    {
        $this->documentService = $documentService;
    }

    /**
     * Display a listing of documents
     */
    public function index(Request $request)
    {
        $query = Document::with(['creator', 'signers'])
            ->where('created_by', auth()->id());

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Search
        if ($request->has('search')) {
            $query->where(function($q) use ($request) {
                $q->where('title', 'like', "%{$request->search}%")
                  ->orWhere('description', 'like', "%{$request->search}%");
            });
        }

        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $documents = $query->paginate($request->get('per_page', 15));

        return response()->json($documents);
    }

    /**
     * Store a newly created document
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'file' => 'required|file|mimes:pdf|max:10240', // 10MB max
            'expires_at' => 'nullable|date|after:now',
            'signing_order' => 'nullable|boolean',
        ]);

        try {
            DB::beginTransaction();

            $document = $this->documentService->createDocument(
                $request->file('file'),
                $validated,
                auth()->id()
            );

            DB::commit();

            return response()->json([
                'message' => 'Document uploaded successfully',
                'document' => $document->load(['creator', 'signers'])
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to upload document',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified document
     */
    public function show(Document $document)
    {
        $this->authorize('view', $document);

        return response()->json(
            $document->load([
                'creator',
                'signers',
                'fields',
                'signatures',
                'template'
            ])
        );
    }

    /**
     * Update the specified document
     */
    public function update(Request $request, Document $document)
    {
        $this->authorize('update', $document);

        if (!$document->canBeEdited()) {
            return response()->json([
                'message' => 'Document cannot be edited in current status'
            ], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'expires_at' => 'nullable|date|after:now',
            'signing_order' => 'nullable|boolean',
        ]);

        $document->update($validated);

        return response()->json([
            'message' => 'Document updated successfully',
            'document' => $document
        ]);
    }

    /**
     * Remove the specified document
     */
    public function destroy(Document $document)
    {
        $this->authorize('delete', $document);

        $document->delete();

        return response()->json([
            'message' => 'Document deleted successfully'
        ]);
    }

    /**
     * Send document for signing
     */
    public function send(Document $document)
    {
        $this->authorize('update', $document);

        if ($document->signers()->count() === 0) {
            return response()->json([
                'message' => 'Please add at least one signer before sending'
            ], 400);
        }

        try {
            $this->documentService->sendDocument($document);

            return response()->json([
                'message' => 'Document sent successfully',
                'document' => $document->fresh()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to send document',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Void a document
     */
    public function void(Request $request, Document $document)
    {
        $this->authorize('update', $document);

        $validated = $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        $document->update([
            'status' => Document::STATUS_VOIDED,
            'voided_at' => now(),
            'voided_reason' => $validated['reason']
        ]);

        $document->logEvent(DocumentEvent::EVENT_VOIDED, auth()->id(), [
            'reason' => $validated['reason']
        ]);

        return response()->json([
            'message' => 'Document voided successfully',
            'document' => $document
        ]);
    }

    /**
     * Download completed document
     */
    public function download(Document $document)
    {
        $this->authorize('view', $document);

        if (!Storage::disk('s3')->exists($document->file_path)) {
            return response()->json([
                'message' => 'Document file not found'
            ], 404);
        }

        $document->logEvent(DocumentEvent::EVENT_DOWNLOADED, auth()->id());

        return Storage::disk('s3')->download(
            $document->file_path,
            $document->original_filename
        );
    }

    /**
     * Get document audit trail
     */
    public function auditTrail(Document $document)
    {
        $this->authorize('view', $document);

        $events = $document->events()
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($events);
    }

    /**
     * Get document events
     */
    public function events(Document $document)
    {
        $this->authorize('view', $document);

        $events = $document->events()
            ->with('user')
            ->latest()
            ->paginate(20);

        return response()->json($events);
    }
}
