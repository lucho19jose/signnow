<?php

namespace App\Services;

use App\Models\Template;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TemplateService
{
    protected $storageService;

    public function __construct(StorageService $storageService)
    {
        $this->storageService = $storageService;
    }

    /**
     * Create a new template
     */
    public function createTemplate(UploadedFile $file, array $data, User $user)
    {
        DB::beginTransaction();

        try {
            // Upload file to storage
            $filePath = $this->storageService->uploadTemplate($file, $user->id);

            // Get file metadata
            $fileSize = $file->getSize();
            $mimeType = $file->getMimeType();

            // Get PDF page count (if PDF)
            $pageCount = $this->getPdfPageCount($file);

            // Create template
            $template = Template::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'category' => $data['category'] ?? 'general',
                'file_path' => $filePath,
                'file_size' => $fileSize,
                'mime_type' => $mimeType,
                'page_count' => $pageCount,
                'is_public' => $data['is_public'] ?? false,
                'is_active' => true,
                'usage_count' => 0,
                'settings' => $data['settings'] ?? [],
            ]);

            DB::commit();

            return $template;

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
     * Duplicate a template
     */
    public function duplicateTemplate(Template $template, User $user)
    {
        DB::beginTransaction();

        try {
            // Copy the file
            $newFilePath = $this->copyTemplateFile($template->file_path);

            // Create new template
            $newTemplate = Template::create([
                'user_id' => $user->id,
                'name' => $template->name . ' (Copy)',
                'description' => $template->description,
                'category' => $template->category,
                'file_path' => $newFilePath,
                'file_size' => $template->file_size,
                'mime_type' => $template->mime_type,
                'page_count' => $template->page_count,
                'is_public' => false, // Copies are private by default
                'is_active' => true,
                'usage_count' => 0,
                'settings' => $template->settings,
            ]);

            // Copy fields if they exist
            foreach ($template->fields as $field) {
                $newTemplate->fields()->create([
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

            return $newTemplate;

        } catch (\Exception $e) {
            DB::rollBack();

            if (isset($newFilePath)) {
                $this->storageService->deleteFile($newFilePath);
            }

            throw $e;
        }
    }

    /**
     * Copy template file
     */
    protected function copyTemplateFile($originalPath)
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
            $content = file_get_contents($file->getRealPath());
            $count = preg_match_all("/\/Page\W/", $content);

            return $count > 0 ? $count : 1;

        } catch (\Exception $e) {
            return 1;
        }
    }

    /**
     * Delete template and its file
     */
    public function deleteTemplate(Template $template)
    {
        DB::beginTransaction();

        try {
            // Delete file from storage
            $this->storageService->deleteFile($template->file_path);

            // Delete thumbnail if exists
            if ($template->thumbnail_path) {
                $this->storageService->deleteFile($template->thumbnail_path);
            }

            // Delete template
            $template->delete();

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
