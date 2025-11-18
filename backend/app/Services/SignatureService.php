<?php

namespace App\Services;

use App\Models\DocumentSigner;
use App\Models\Signature;
use App\Models\DocumentFieldValue;
use App\Models\DocumentEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class SignatureService
{
    protected DocumentService $documentService;

    public function __construct(DocumentService $documentService)
    {
        $this->documentService = $documentService;
    }

    /**
     * Process signature and complete signing
     */
    public function processSignature(
        DocumentSigner $signer,
        string $signatureType,
        string $signatureData,
        array $fields,
        Request $request
    ): void {
        DB::beginTransaction();

        try {
            $document = $signer->document;

            // Save signature image if drawn
            $signatureImageUrl = null;
            if ($signatureType === 'drawn') {
                $signatureImageUrl = $this->saveSignatureImage($signatureData);
            }

            // Create signature record
            $signature = Signature::create([
                'document_id' => $document->id,
                'signer_id' => $signer->id,
                'user_id' => auth()->id(),
                'signature_type' => $signatureType,
                'signature_data' => $signatureData,
                'signature_image_url' => $signatureImageUrl,
                'signed_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // Save field values
            foreach ($fields as $fieldData) {
                DocumentFieldValue::create([
                    'document_id' => $document->id,
                    'field_id' => $fieldData['field_id'],
                    'signer_id' => $signer->id,
                    'value' => $fieldData['value'],
                    'signed_at' => now(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }

            // Mark signer as completed
            $signer->markAsCompleted();

            // Log event
            $document->logEvent(DocumentEvent::EVENT_SIGNED, null, [
                'signer_email' => $signer->email,
                'signer_name' => $signer->name
            ]);

            // Update document status
            if ($document->status === $document::STATUS_PENDING) {
                $document->update([
                    'status' => $document::STATUS_IN_PROGRESS
                ]);
            }

            // Check if all signers completed
            $this->documentService->checkAndCompleteDocument($document);

            // If sequential signing, notify next signer
            if ($document->signing_order) {
                $this->notifyNextSigner($document, $signer->order);
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Save signature image to storage
     */
    protected function saveSignatureImage(string $base64Data): string
    {
        // Remove data:image/png;base64, prefix if present
        $image = preg_replace('/^data:image\/\w+;base64,/', '', $base64Data);
        $image = base64_decode($image);

        $filename = Str::uuid() . '.png';
        $path = 'signatures/' . $filename;

        Storage::disk('s3')->put($path, $image);

        return Storage::disk('s3')->url($path);
    }

    /**
     * Notify next signer in sequential signing
     */
    protected function notifyNextSigner($document, int $currentOrder): void
    {
        $nextSigner = $document->signers()
            ->where('order', $currentOrder + 1)
            ->where('status', DocumentSigner::STATUS_PENDING)
            ->first();

        if ($nextSigner) {
            app(SignerService::class)->sendSigningInvitation($nextSigner);
        }
    }
}
