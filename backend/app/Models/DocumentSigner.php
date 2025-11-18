<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class DocumentSigner extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'uuid',
        'document_id',
        'name',
        'email',
        'phone',
        'company',
        'job_title',
        'role',
        'order_index',
        'signing_order',
        'status',
        'access_token',
        'personal_message',
        'verification_method',
        'require_authentication',
        'can_delegate',
        'can_reject',
        'signed_at',
        'viewed_at',
        'ip_address',
        'user_agent',
        'rejection_reason',
    ];

    protected $casts = [
        'order_index' => 'integer',
        'require_authentication' => 'boolean',
        'can_delegate' => 'boolean',
        'can_reject' => 'boolean',
        'signed_at' => 'datetime',
        'viewed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = ['status_label', 'signing_url'];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($signer) {
            if (empty($signer->uuid)) {
                $signer->uuid = (string) Str::uuid();
            }
            if (empty($signer->access_token)) {
                $signer->access_token = Str::random(64);
            }
        });
    }

    // Activity Log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'signed_at', 'rejection_reason'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function fieldValues()
    {
        return $this->hasMany(DocumentFieldValue::class, 'signer_id');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeSigned($query)
    {
        return $query->where('status', 'signed');
    }

    public function scopeByEmail($query, $email)
    {
        return $query->where('email', $email);
    }

    public function scopeByOrder($query)
    {
        return $query->orderBy('order_index');
    }

    // Accessors
    public function getStatusLabelAttribute()
    {
        $labels = [
            'pending' => 'Pending',
            'viewed' => 'Viewed',
            'signed' => 'Signed',
            'rejected' => 'Rejected',
            'expired' => 'Expired',
        ];

        return $labels[$this->status] ?? 'Unknown';
    }

    public function getSigningUrlAttribute()
    {
        $frontendUrl = config('app.frontend_url');
        return "{$frontendUrl}/sign/{$this->access_token}";
    }

    // Helper Methods
    public function isSigner()
    {
        return $this->role === 'signer';
    }

    public function isApprover()
    {
        return $this->role === 'approver';
    }

    public function hasSigned()
    {
        return $this->status === 'signed';
    }

    public function canSign()
    {
        if (!$this->isSigner()) {
            return false;
        }

        if ($this->hasSigned() || $this->status === 'rejected') {
            return false;
        }

        // Check if document is still valid
        if (!$this->document->canBeSigned()) {
            return false;
        }

        // Check signing order
        if ($this->signing_order === 'sequential') {
            $previousSigners = $this->document->signers()
                ->where('order_index', '<', $this->order_index)
                ->where('role', 'signer')
                ->get();

            foreach ($previousSigners as $prevSigner) {
                if (!$prevSigner->hasSigned()) {
                    return false;
                }
            }
        }

        return true;
    }

    public function markAsViewed($ipAddress = null, $userAgent = null)
    {
        if ($this->status === 'pending') {
            $this->update([
                'status' => 'viewed',
                'viewed_at' => now(),
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ]);

            $this->document->events()->create([
                'event_type' => 'signer_viewed',
                'signer_id' => $this->id,
                'description' => "{$this->name} viewed the document",
                'metadata' => [
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                ],
            ]);
        }
    }

    public function markAsSigned($ipAddress = null, $userAgent = null)
    {
        $this->update([
            'status' => 'signed',
            'signed_at' => now(),
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);

        $this->document->events()->create([
            'event_type' => 'signer_signed',
            'signer_id' => $this->id,
            'description' => "{$this->name} signed the document",
            'metadata' => [
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ],
        ]);

        // Update document status
        if ($this->document->status === 'sent') {
            $this->document->update(['status' => 'in_progress']);
        }

        // Check if all signers have signed
        if ($this->document->allSignersCompleted()) {
            $this->document->markAsCompleted();
        }
    }

    public function reject($reason)
    {
        $this->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
        ]);

        $this->document->update(['status' => 'rejected']);

        $this->document->events()->create([
            'event_type' => 'signer_rejected',
            'signer_id' => $this->id,
            'description' => "{$this->name} rejected the document",
            'metadata' => [
                'reason' => $reason,
            ],
        ]);
    }
}
