<?php

namespace App\Services;

use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DocumentService
{
    protected $storageService;
    protected $notificationService;

    public function __construct(StorageService $storageService, NotificationService $notificationService)
    {
        $this->storageService = $storageService;
        $this->notificationService = $notificationService;
    }

    /**
     * Create a new document
     */
    public function createDocument(UploadedFile $file, array $data, User $user)
    {
        DB::beginTransaction();

        try {
            // Upload file to storage
            $filePath = $this->storageService->uploadFile($file);

            // Get file metadata
            $fileSize = $file->getSize();
            $fileHash = hash_file('sha256', $file->getRealPath());
            $mimeType = $file->getMimeType();

            // Get PDF page count (if PDF)
            $pageCount = $this->getPdfPageCount($file);

            // Create document
            $document = Document::create([
                'user_id' => $user->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'reference' => $data['reference'] ?? null,
                'original_filename' => $file->getClientOriginalName(),
                'file_path' => $filePath,
                'file_size' => $fileSize,
                'file_hash' => $fileHash,
                'mime_type' => $mimeType,
                'page_count' => $pageCount,
                'status' => 'draft',
                'expires_at' => $data['expires_at'] ?? now()->addDays(30),
            ]);

            // Log creation event
            $document->events()->create([
                'user_id' => $user->id,
                'event_type' => 'created',
                'description' => 'Document created',
            ]);

            DB::commit();

            return $document;

        } catch (\Exception $e) {
            DB::rollBack();

            // Clean up uploaded file if exists
            if (isset($filePath)) {
                $this->storageService->deleteFile($filePath);
            }

            throw $e;
        }
    }

    /**
     * Send document to signers
     */
    public function sendDocument(Document $document)
    {
        DB::beginTransaction();

        try {
            $document->markAsSent();

            // Send notifications to all signers
            foreach ($document->signers as $signer) {
                $this->notificationService->sendSigningRequest($signer);
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Send reminders to pending signers
     */
    public function sendReminders(Document $document)
    {
        $pendingSigners = $document->signers()
            ->whereIn('status', ['pending', 'viewed'])
            ->get();

        foreach ($pendingSigners as $signer) {
            $this->notificationService->sendSigningReminder($signer);
        }
    }

    /**
     * Duplicate a document
     */
    public function duplicateDocument(Document $document)
    {
        DB::beginTransaction();

        try {
            // Copy the file
            $newFilePath = $this->copyDocumentFile($document->file_path);

            // Create new document
            $newDocument = Document::create([
                'user_id' => $document->user_id,
                'title' => $document->title . ' (Copy)',
                'description' => $document->description,
                'reference' => $document->reference,
                'original_filename' => $document->original_filename,
                'file_path' => $newFilePath,
                'file_size' => $document->file_size,
                'file_hash' => $document->file_hash,
                'mime_type' => $document->mime_type,
                'page_count' => $document->page_count,
                'status' => 'draft',
                'template_id' => $document->template_id,
                'expires_at' => now()->addDays(30),
            ]);

            // Copy signers
            foreach ($document->signers as $signer) {
                $newDocument->signers()->create([
                    'name' => $signer->name,
                    'email' => $signer->email,
                    'phone' => $signer->phone,
                    'company' => $signer->company,
                    'job_title' => $signer->job_title,
                    'role' => $signer->role,
                    'order_index' => $signer->order_index,
                    'signing_order' => $signer->signing_order,
                    'personal_message' => $signer->personal_message,
                    'require_authentication' => $signer->require_authentication,
                    'can_delegate' => $signer->can_delegate,
                    'can_reject' => $signer->can_reject,
                ]);
            }

            // Copy fields
            foreach ($document->fields as $field) {
                $newDocument->fields()->create([
                    'signer_id' => $field->signer_id,
                    'field_type' => $field->field_type,
                    'field_name' => $field->field_name,
                    'placeholder' => $field->placeholder,
                    'required' => $field->required,
                    'page_number' => $field->page_number,
                    'x_position' => $field->x_position,
                    'y_position' => $field->y_position,
                    'width' => $field->width,
                    'height' => $field->height,
                    'font_size' => $field->font_size,
                    'font_family' => $field->font_family,
                    'validation_rules' => $field->validation_rules,
                    'options' => $field->options,
                    'default_value' => $field->default_value,
                    'order_index' => $field->order_index,
                ]);
            }

            DB::commit();

            return $newDocument;

        } catch (\Exception $e) {
            DB::rollBack();

            if (isset($newFilePath)) {
                $this->storageService->deleteFile($newFilePath);
            }

            throw $e;
        }
    }

    /**
     * Copy document file
     */
    protected function copyDocumentFile($originalPath)
    {
        $pathInfo = pathinfo($originalPath);
        $newFilename = Str::uuid() . '.' . $pathInfo['extension'];
        $newPath = $pathInfo['dirname'] . '/' . $newFilename;

        $this->storageService->copyFile($originalPath, $newPath);

        return $newPath;
    }

    /**
     * Get PDF page count
     */
    protected function getPdfPageCount($file)
    {
        try {
            // Simple page count extraction from PDF
            $content = file_get_contents($file->getRealPath());
            $count = preg_match_all("/\/Page\W/", $content);

            return $count > 0 ? $count : 1;

        } catch (\Exception $e) {
            return 1; // Default to 1 page on error
        }
    }

    /**
     * Check document expiration
     */
    public function checkExpiredDocuments()
    {
        $expiredDocuments = Document::expired()->get();

        foreach ($expiredDocuments as $document) {
            $document->update(['status' => 'expired']);

            $document->events()->create([
                'event_type' => 'expired',
                'description' => 'Document expired',
            ]);

            // Notify owner
            $this->notificationService->sendDocumentExpiredNotification($document);
        }

        return $expiredDocuments->count();
    }
}
