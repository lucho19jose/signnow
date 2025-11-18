<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Document extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    const STATUS_DRAFT = 'draft';
    const STATUS_PENDING = 'pending';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_VOIDED = 'voided';
    const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'title',
        'description',
        'original_filename',
        'file_path',
        'file_size',
        'file_hash',
        'mime_type',
        'page_count',
        'status',
        'created_by',
        'signing_order',
        'expires_at',
        'completed_at',
        'voided_at',
        'voided_reason',
        'template_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
            'voided_at' => 'datetime',
            'metadata' => 'array',
            'signing_order' => 'boolean',
        ];
    }

    // Activity log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'status', 'expires_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function signers()
    {
        return $this->hasMany(DocumentSigner::class);
    }

    public function fields()
    {
        return $this->hasMany(DocumentField::class);
    }

    public function fieldValues()
    {
        return $this->hasMany(DocumentFieldValue::class);
    }

    public function events()
    {
        return $this->hasMany(DocumentEvent::class);
    }

    public function signatures()
    {
        return $this->hasMany(Signature::class);
    }

    public function template()
    {
        return $this->belongsTo(Template::class);
    }

    public function folders()
    {
        return $this->belongsToMany(Folder::class, 'document_folder');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'document_tag');
    }

    // Scopes
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', [
            self::STATUS_DRAFT,
            self::STATUS_PENDING,
            self::STATUS_IN_PROGRESS
        ]);
    }

    public function scopeOwnedBy($query, int $userId)
    {
        return $query->where('created_by', $userId);
    }

    public function scopeExpired($query)
    {
        return $query->where('status', self::STATUS_PENDING)
            ->where('expires_at', '<', now());
    }

    // Helper methods
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isVoided(): bool
    {
        return $this->status === self::STATUS_VOIDED;
    }

    public function canBeEdited(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function canBeSigned(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_IN_PROGRESS
        ]);
    }

    public function allSignersCompleted(): bool
    {
        return $this->signers()
            ->where('status', '!=', DocumentSigner::STATUS_COMPLETED)
            ->count() === 0;
    }

    public function getProgress(): float
    {
        $total = $this->signers()->count();
        if ($total === 0) {
            return 0;
        }

        $completed = $this->signers()
            ->where('status', DocumentSigner::STATUS_COMPLETED)
            ->count();

        return round(($completed / $total) * 100, 2);
    }

    public function logEvent(string $event, ?int $userId = null, ?array $metadata = null): void
    {
        $this->events()->create([
            'event_type' => $event,
            'user_id' => $userId,
            'metadata' => $metadata,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
