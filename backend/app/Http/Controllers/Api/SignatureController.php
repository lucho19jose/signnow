<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DocumentSigner;
use App\Models\Document;
use App\Models\Signature;
use App\Services\SignatureService;
use Illuminate\Http\Request;

class SignatureController extends Controller
{
    protected SignatureService $signatureService;

    public function __construct(SignatureService $signatureService)
    {
        $this->signatureService = $signatureService;
    }

    /**
     * Get document to sign (public route with token)
     */
    public function getDocumentToSign(string $token)
    {
        $signer = DocumentSigner::where('access_token', $token)
            ->with(['document.fields', 'document.creator'])
            ->firstOrFail();

        if (!$signer->canSign()) {
            return response()->json([
                'message' => 'This signing link has expired or is no longer valid'
            ], 403);
        }

        // Mark as viewed
        $signer->markAsViewed();

        return response()->json([
            'document' => $signer->document,
            'signer' => $signer,
            'fields' => $signer->document->fields()
                ->where('signer_id', $signer->id)
                ->get()
        ]);
    }

    /**
     * Sign document (public route with token)
     */
    public function signDocument(Request $request, string $token)
    {
        $signer = DocumentSigner::where('access_token', $token)
            ->with('document')
            ->firstOrFail();

        if (!$signer->canSign()) {
            return response()->json([
                'message' => 'This signing link has expired or is no longer valid'
            ], 403);
        }

        $validated = $request->validate([
            'signature_type' => 'required|in:typed,drawn,uploaded',
            'signature_data' => 'required|string',
            'fields' => 'nullable|array',
            'fields.*.field_id' => 'required|exists:document_fields,id',
            'fields.*.value' => 'required|string',
        ]);

        try {
            $this->signatureService->processSignature(
                $signer,
                $validated['signature_type'],
                $validated['signature_data'],
                $validated['fields'] ?? [],
                $request
            );

            return response()->json([
                'message' => 'Document signed successfully',
                'document' => $signer->document->fresh()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to sign document',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
