<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentEvent extends Model
{
    use HasFactory;

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'document_id',
        'signer_id',
        'user_id',
        'event_type',
        'description',
        'metadata',
        'ip_address',
        'user_agent',
        'geolocation',
        'created_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Get the document that owns the event.
     */
    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Get the signer associated with this event.
     */
    public function signer()
    {
        return $this->belongsTo(DocumentSigner::class, 'signer_id');
    }

    /**
     * Get the user associated with this event.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include events of a specific type.
     */
    public function scopeEventType($query, string $eventType)
    {
        return $query->where('event_type', $eventType);
    }

    /**
     * Scope a query to only include events for a specific document.
     */
    public function scopeForDocument($query, int $documentId)
    {
        return $query->where('document_id', $documentId);
    }

    /**
     * Scope a query to only include events by a specific signer.
     */
    public function scopeBySigner($query, int $signerId)
    {
        return $query->where('signer_id', $signerId);
    }

    /**
     * Scope a query to only include events by a specific user.
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope a query to order events by creation date (newest first).
     */
    public function scopeLatest($query)
    {
        return $query->orderBy('created_at', 'desc');
    }
}
