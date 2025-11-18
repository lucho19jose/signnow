<?php

namespace App\Services;

use App\Models\DocumentSigner;
use App\Models\Signature;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;

class SignatureService
{
    protected $storageService;
    protected $notificationService;

    public function __construct(StorageService $storageService, NotificationService $notificationService)
    {
        $this->storageService = $storageService;
        $this->notificationService = $notificationService;
    }

    /**
     * Create a new signature
     */
    public function createSignature(User $user, array $data)
    {
        DB::beginTransaction();

        try {
            $signatureData = [
                'user_id' => $user->id,
                'name' => $data['name'],
                'signature_type' => $data['signature_type'],
                'font_family' => $data['font_family'] ?? null,
                'is_default' => $data['is_default'] ?? false,
            ];

            // Handle different signature types
            if ($data['signature_type'] === 'image' && isset($data['signature_image'])) {
                $signaturePath = $this->storageService->uploadSignature(
                    $data['signature_image'],
                    $user->id
                );
                $signatureData['signature_path'] = $signaturePath;
            } else {
                $signatureData['signature_data'] = $data['signature_data'];
            }

            // Handle initials if provided
            if (isset($data['initials_data'])) {
                $signatureData['initials_data'] = $data['initials_data'];
            }

            $signature = Signature::create($signatureData);

            DB::commit();

            return $signature;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Sign a document
     */
    public function signDocument(DocumentSigner $signer, array $data, $ipAddress = null, $userAgent = null)
    {
        DB::beginTransaction();

        try {
            // Create or get signature
            $signature = null;
            if (isset($data['signature_id'])) {
                $signature = Signature::findOrFail($data['signature_id']);
            }

            // Process field values
            if (isset($data['fields']) && is_array($data['fields'])) {
                foreach ($data['fields'] as $fieldData) {
                    $signer->document->fieldValues()->create([
                        'document_id' => $signer->document_id,
                        'field_id' => $fieldData['field_id'],
                        'signer_id' => $signer->id,
                        'value' => $fieldData['value'],
                        'signature_id' => $signature ? $signature->id : null,
                        'signed_at' => now(),
                        'ip_address' => $ipAddress,
                        'user_agent' => $userAgent,
                    ]);
                }
            }

            // Mark signer as signed
            $signer->markAsSigned($ipAddress, $userAgent);

            // Send notifications
            $this->notificationService->sendSignatureCompleteNotification($signer);

            // If document is now complete, send completion notification
            if ($signer->document->isCompleted()) {
                $this->notificationService->sendDocumentCompleteNotification($signer->document);
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Apply signature to PDF document
     * This would use a PDF library like TCPDF or FPDI
     */
    public function applySignatureToPdf($documentPath, $signatureData, $position)
    {
        // TODO: Implement PDF signature application using TCPDF/FPDI
        // This is a placeholder for the actual implementation

        // Example logic:
        // 1. Load the PDF
        // 2. Add signature image/text at the specified position
        // 3. Save the modified PDF
        // 4. Return the new PDF path

        return $documentPath;
    }

    /**
     * Generate signature image from typed text
     */
    public function generateTypedSignature($text, $fontFamily = 'Arial', $fontSize = 24)
    {
        // TODO: Implement signature image generation
        // This would use GD or Imagick to create an image from text

        // Example logic:
        // 1. Create a blank image
        // 2. Add text with specified font
        // 3. Save as PNG
        // 4. Return image path

        return null;
    }

    /**
     * Validate signature data (drawn signature)
     */
    public function validateDrawnSignature($signatureData)
    {
        // Validate that the signature data is valid SVG or image data
        if (empty($signatureData)) {
            return false;
        }

        // Check if it's base64 encoded image
        if (preg_match('/^data:image\/(\w+);base64,/', $signatureData)) {
            return true;
        }

        // Check if it's SVG
        if (strpos($signatureData, '<svg') !== false) {
            return true;
        }

        return false;
    }
}
