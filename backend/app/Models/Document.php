<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'user_id',
        'title',
        'description',
        'reference',
        'original_filename',
        'file_path',
        'file_size',
        'file_hash',
        'mime_type',
        'page_count',
        'status',
        'template_id',
        'expires_at',
        'completed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'page_count' => 'integer',
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Get the user who created the document.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the signers for the document.
     */
    public function signers()
    {
        return $this->hasMany(DocumentSigner::class);
    }

    /**
     * Get the fields for the document.
     */
    public function fields()
    {
        return $this->hasMany(DocumentField::class);
    }

    /**
     * Get the events for the document.
     */
    public function events()
    {
        return $this->hasMany(DocumentEvent::class);
    }

    /**
     * Get the field values for the document.
     */
    public function fieldValues()
    {
        return $this->hasManyThrough(DocumentFieldValue::class, DocumentField::class, 'document_id', 'field_id');
    }

    /**
     * Get the template used for this document.
     */
    public function template()
    {
        return $this->belongsTo(Template::class);
    }

    /**
     * Get the folders this document belongs to.
     */
    public function folders()
    {
        return $this->belongsToMany(Folder::class, 'document_folder')->withTimestamps();
    }

    /**
     * Get the tags for this document.
     */
    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'document_tag')->withTimestamps();
    }

    /**
     * Scope a query to only include documents with a specific status.
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include draft documents.
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope a query to only include sent documents.
     */
    public function scopeSent($query)
    {
        return $query->where('status', 'sent');
    }

    /**
     * Scope a query to only include in-progress documents.
     */
    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    /**
     * Scope a query to only include completed documents.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope a query to only include rejected documents.
     */
    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    /**
     * Scope a query to only include cancelled documents.
     */
    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    /**
     * Scope a query to only include expired documents.
     */
    public function scopeExpired($query)
    {
        return $query->where('status', 'expired');
    }

    /**
     * Scope a query to only include documents that have not expired.
     */
    public function scopeNotExpired($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
    }

    /**
     * Scope a query to only include documents created by a specific user.
     */
    public function scopeCreatedBy($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Check if the document is expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Check if the document is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if the document is in draft status.
     */
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }
}
