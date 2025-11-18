<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DocumentSigner extends Model
{
    use HasFactory;

    const STATUS_PENDING = 'pending';
    const STATUS_VIEWED = 'viewed';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_DECLINED = 'declined';

    protected $fillable = [
        'document_id',
        'name',
        'email',
        'role',
        'order',
        'status',
        'access_token',
        'token_expires_at',
        'signed_at',
        'declined_at',
        'declined_reason',
        'sent_at',
        'viewed_at',
        'reminder_sent_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'token_expires_at' => 'datetime',
            'signed_at' => 'datetime',
            'declined_at' => 'datetime',
            'sent_at' => 'datetime',
            'viewed_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($signer) {
            if (empty($signer->access_token)) {
                $signer->access_token = Str::random(64);
            }
            if (empty($signer->token_expires_at)) {
                $signer->token_expires_at = now()->addDays(30);
            }
        });
    }

    // Relationships
    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'email', 'email');
    }

    public function signatures()
    {
        return $this->hasMany(Signature::class, 'signer_id');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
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

    public function canSign(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_VIEWED,
            self::STATUS_IN_PROGRESS
        ]) && $this->token_expires_at > now();
    }

    public function regenerateToken(): void
    {
        $this->update([
            'access_token' => Str::random(64),
            'token_expires_at' => now()->addDays(30),
        ]);
    }

    public function markAsViewed(): void
    {
        if ($this->status === self::STATUS_PENDING) {
            $this->update([
                'status' => self::STATUS_VIEWED,
                'viewed_at' => now(),
            ]);
        }
    }

    public function markAsCompleted(): void
    {
        $this->update([
            'status' => self::STATUS_COMPLETED,
            'signed_at' => now(),
        ]);
    }

    public function getSigningUrl(): string
    {
        return url("/sign/{$this->access_token}");
    }
}
