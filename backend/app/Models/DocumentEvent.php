<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentEvent extends Model
{
    use HasFactory;

    const EVENT_CREATED = 'created';
    const EVENT_UPLOADED = 'uploaded';
    const EVENT_SENT = 'sent';
    const EVENT_VIEWED = 'viewed';
    const EVENT_SIGNED = 'signed';
    const EVENT_COMPLETED = 'completed';
    const EVENT_VOIDED = 'voided';
    const EVENT_DOWNLOADED = 'downloaded';
    const EVENT_EXPIRED = 'expired';
    const EVENT_REMINDER_SENT = 'reminder_sent';
    const EVENT_DECLINED = 'declined';

    protected $fillable = [
        'document_id',
        'user_id',
        'event_type',
        'description',
        'ip_address',
        'user_agent',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    // Relationships
    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
