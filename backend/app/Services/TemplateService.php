<?php

namespace App\Services;

use App\Models\Template;
use App\Models\Document;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TemplateService
{
    protected DocumentService $documentService;

    public function __construct(DocumentService $documentService)
    {
        $this->documentService = $documentService;
    }

    /**
     * Create a new template
     */
    public function createTemplate(UploadedFile $file, array $data, int $userId): Template
    {
        // Generate unique filename
        $filename = Str::uuid() . '.pdf';
        $path = 'templates/' . $filename;

        // Upload to S3
        Storage::disk('s3')->put($path, file_get_contents($file->getRealPath()));

        // Create template record
        $template = Template::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'category' => $data['category'] ?? 'General',
            'file_path' => $path,
            'created_by' => $userId,
            'is_public' => $data['is_public'] ?? false,
            'is_active' => true,
            'fields_config' => $data['fields_config'] ?? [],
            'usage_count' => 0,
        ]);

        return $template;
    }

    /**
     * Create document from template
     */
    public function createDocumentFromTemplate(Template $template, array $data, int $userId): Document
    {
        // Copy template file to new document location
        $sourceFile = $template->file_path;
        $filename = Str::uuid() . '.pdf';
        $destinationPath = 'documents/' . $filename;

        Storage::disk('s3')->copy($sourceFile, $destinationPath);

        // Create document
        $document = Document::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'original_filename' => $data['title'] . '.pdf',
            'file_path' => $destinationPath,
            'file_size' => Storage::disk('s3')->size($sourceFile),
            'file_hash' => hash('sha256', Storage::disk('s3')->get($sourceFile)),
            'mime_type' => 'application/pdf',
            'status' => Document::STATUS_DRAFT,
            'created_by' => $userId,
            'template_id' => $template->id,
        ]);

        // Copy fields from template config
        if (!empty($template->fields_config)) {
            foreach ($template->fields_config as $fieldConfig) {
                $document->fields()->create($fieldConfig);
            }
        }

        // Increment template usage count
        $template->incrementUsage();

        return $document;
    }
}
