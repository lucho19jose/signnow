<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentEvent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentService
{
    /**
     * Create a new document
     */
    public function createDocument(UploadedFile $file, array $data, int $userId): Document
    {
        // Generate unique filename
        $filename = Str::uuid() . '.pdf';
        $path = 'documents/' . $filename;

        // Upload to S3
        Storage::disk('s3')->put($path, file_get_contents($file->getRealPath()));

        // Create document record
        $document = Document::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'original_filename' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'file_hash' => hash_file('sha256', $file->getRealPath()),
            'mime_type' => $file->getMimeType(),
            'status' => Document::STATUS_DRAFT,
            'created_by' => $userId,
            'signing_order' => $data['signing_order'] ?? false,
            'expires_at' => $data['expires_at'] ?? null,
        ]);

        // Log event
        $document->logEvent(DocumentEvent::EVENT_CREATED, $userId);

        return $document;
    }

    /**
     * Send document for signing
     */
    public function sendDocument(Document $document): void
    {
        $document->update([
            'status' => Document::STATUS_PENDING
        ]);

        // Send emails to all signers
        $signers = $document->signing_order
            ? $document->signers()->where('order', 1)->get()
            : $document->signers;

        foreach ($signers as $signer) {
            app(SignerService::class)->sendSigningInvitation($signer);
        }

        $document->logEvent(DocumentEvent::EVENT_SENT, auth()->id());
    }

    /**
     * Process document completion
     */
    public function checkAndCompleteDocument(Document $document): void
    {
        if ($document->allSignersCompleted()) {
            $document->update([
                'status' => Document::STATUS_COMPLETED,
                'completed_at' => now()
            ]);

            $document->logEvent(DocumentEvent::EVENT_COMPLETED);

            // Send completion notification to document creator
            \Illuminate\Support\Facades\Mail::to($document->creator->email)
                ->send(new \App\Mail\DocumentCompleted($document));

            // Also notify all signers
            foreach ($document->signers as $signer) {
                \Illuminate\Support\Facades\Mail::to($signer->email)
                    ->send(new \App\Mail\DocumentCompleted($document));
            }
        }
    }
}
