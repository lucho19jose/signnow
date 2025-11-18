<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Document extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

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

    protected $casts = [
        'file_size' => 'integer',
        'page_count' => 'integer',
        'expires_at' => 'datetime',
        'completed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $appends = ['status_label', 'progress_percentage'];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($document) {
            if (empty($document->uuid)) {
                $document->uuid = (string) Str::uuid();
            }
        });
    }

    // Activity Log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'status', 'expires_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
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
        return $this->hasMany(DocumentEvent::class)->orderBy('created_at', 'desc');
    }

    public function template()
    {
        return $this->belongsTo(Template::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'document_tags');
    }

    public function folder()
    {
        return $this->belongsTo(Folder::class);
    }

    // Scopes
    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['draft', 'sent', 'in_progress']);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeExpired($query)
    {
        return $query->where('status', '!=', 'completed')
            ->where('expires_at', '<', now());
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    // Accessors
    public function getStatusLabelAttribute()
    {
        $labels = [
            'draft' => 'Draft',
            'sent' => 'Sent',
            'in_progress' => 'In Progress',
            'completed' => 'Completed',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
            'expired' => 'Expired',
        ];

        return $labels[$this->status] ?? 'Unknown';
    }

    public function getProgressPercentageAttribute()
    {
        $totalSigners = $this->signers()->count();
        if ($totalSigners === 0) {
            return 0;
        }

        $signedSigners = $this->signers()->where('status', 'signed')->count();
        return round(($signedSigners / $totalSigners) * 100);
    }

    public function getFileSizeFormattedAttribute()
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];

        for ($i = 0; $bytes > 1024; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }

    // Helper Methods
    public function isExpired()
    {
        return $this->expires_at && $this->expires_at->isPast() && $this->status !== 'completed';
    }

    public function isCompleted()
    {
        return $this->status === 'completed';
    }

    public function canBeSigned()
    {
        return in_array($this->status, ['sent', 'in_progress']) && !$this->isExpired();
    }

    public function canBeCancelled()
    {
        return in_array($this->status, ['draft', 'sent', 'in_progress']);
    }

    public function allSignersCompleted()
    {
        return $this->signers()->where('status', '!=', 'signed')->count() === 0;
    }

    public function markAsCompleted()
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        // Log event
        $this->events()->create([
            'event_type' => 'completed',
            'description' => 'Document completed - all signers have signed',
        ]);
    }

    public function markAsSent()
    {
        $this->update(['status' => 'sent']);

        $this->events()->create([
            'event_type' => 'sent',
            'description' => 'Document sent to signers',
        ]);
    }

    public function cancel($reason = null)
    {
        $this->update(['status' => 'cancelled']);

        $this->events()->create([
            'event_type' => 'cancelled',
            'description' => $reason ?? 'Document cancelled by owner',
        ]);
    }
}
