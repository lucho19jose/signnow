<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;

class StorageService
{
    protected $disk;

    public function __construct()
    {
        $this->disk = config('filesystems.default');
    }

    /**
     * Upload a file to storage
     */
    public function uploadFile(UploadedFile $file, $folder = 'documents')
    {
        $filename = $this->generateUniqueFilename($file);
        $path = $folder . '/' . date('Y/m') . '/' . $filename;

        Storage::disk($this->disk)->put($path, file_get_contents($file), 'private');

        return $path;
    }

    /**
     * Generate a unique filename
     */
    protected function generateUniqueFilename(UploadedFile $file)
    {
        $extension = $file->getClientOriginalExtension();
        $filename = Str::uuid() . '.' . $extension;

        return $filename;
    }

    /**
     * Get a signed URL for a file
     */
    public function getSignedUrl($path, $expiration = 3600)
    {
        if ($this->disk === 's3') {
            return Storage::disk($this->disk)->temporaryUrl(
                $path,
                now()->addSeconds($expiration)
            );
        }

        // For local storage, return the full path
        return Storage::disk($this->disk)->url($path);
    }

    /**
     * Get file contents
     */
    public function getFile($path)
    {
        return Storage::disk($this->disk)->get($path);
    }

    /**
     * Check if file exists
     */
    public function fileExists($path)
    {
        return Storage::disk($this->disk)->exists($path);
    }

    /**
     * Delete a file
     */
    public function deleteFile($path)
    {
        if ($this->fileExists($path)) {
            return Storage::disk($this->disk)->delete($path);
        }

        return false;
    }

    /**
     * Copy a file
     */
    public function copyFile($source, $destination)
    {
        return Storage::disk($this->disk)->copy($source, $destination);
    }

    /**
     * Get file size
     */
    public function getFileSize($path)
    {
        return Storage::disk($this->disk)->size($path);
    }

    /**
     * Get file MIME type
     */
    public function getMimeType($path)
    {
        return Storage::disk($this->disk)->mimeType($path);
    }

    /**
     * Upload signature image
     */
    public function uploadSignature(UploadedFile $file, $userId)
    {
        return $this->uploadFile($file, "signatures/{$userId}");
    }

    /**
     * Upload template
     */
    public function uploadTemplate(UploadedFile $file, $userId)
    {
        return $this->uploadFile($file, "templates/{$userId}");
    }

    /**
     * Upload user photo
     */
    public function uploadPhoto(UploadedFile $file, $userId)
    {
        return $this->uploadFile($file, "photos/{$userId}");
    }
}
