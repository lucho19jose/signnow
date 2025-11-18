<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentSigner;
use App\Services\SignerService;
use Illuminate\Http\Request;

class SignerController extends Controller
{
    protected SignerService $signerService;

    public function __construct(SignerService $signerService)
    {
        $this->signerService = $signerService;
    }

    /**
     * Get all signers for a document
     */
    public function index(Document $document)
    {
        $this->authorize('view', $document);

        $signers = $document->signers()
            ->orderBy('order')
            ->get();

        return response()->json($signers);
    }

    /**
     * Add a signer to a document
     */
    public function store(Request $request, Document $document)
    {
        $this->authorize('update', $document);

        if (!$document->canBeEdited()) {
            return response()->json([
                'message' => 'Cannot modify signers for document in current status'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'role' => 'nullable|string|max:100',
            'order' => 'nullable|integer|min:1',
        ]);

        $signer = $document->signers()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'] ?? 'Signer',
            'order' => $validated['order'] ?? ($document->signers()->count() + 1),
            'status' => DocumentSigner::STATUS_PENDING,
        ]);

        return response()->json([
            'message' => 'Signer added successfully',
            'signer' => $signer
        ], 201);
    }

    /**
     * Update a signer
     */
    public function update(Request $request, Document $document, DocumentSigner $signer)
    {
        $this->authorize('update', $document);

        if ($signer->document_id !== $document->id) {
            return response()->json([
                'message' => 'Signer does not belong to this document'
            ], 404);
        }

        if (!$document->canBeEdited()) {
            return response()->json([
                'message' => 'Cannot modify signers for document in current status'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:255',
            'role' => 'sometimes|string|max:100',
            'order' => 'sometimes|integer|min:1',
        ]);

        $signer->update($validated);

        return response()->json([
            'message' => 'Signer updated successfully',
            'signer' => $signer
        ]);
    }

    /**
     * Remove a signer
     */
    public function destroy(Document $document, DocumentSigner $signer)
    {
        $this->authorize('update', $document);

        if ($signer->document_id !== $document->id) {
            return response()->json([
                'message' => 'Signer does not belong to this document'
            ], 404);
        }

        if (!$document->canBeEdited() && !$signer->isPending()) {
            return response()->json([
                'message' => 'Cannot remove signer in current status'
            ], 403);
        }

        $signer->delete();

        return response()->json([
            'message' => 'Signer removed successfully'
        ]);
    }

    /**
     * Resend signing invitation
     */
    public function resend(Document $document, DocumentSigner $signer)
    {
        $this->authorize('update', $document);

        if ($signer->document_id !== $document->id) {
            return response()->json([
                'message' => 'Signer does not belong to this document'
            ], 404);
        }

        if ($signer->isCompleted()) {
            return response()->json([
                'message' => 'Signer has already completed signing'
            ], 400);
        }

        try {
            $this->signerService->sendSigningInvitation($signer);

            $signer->update([
                'reminder_sent_at' => now()
            ]);

            return response()->json([
                'message' => 'Signing invitation resent successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to resend invitation',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
