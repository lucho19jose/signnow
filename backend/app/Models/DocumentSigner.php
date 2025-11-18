<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentSigner extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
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

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_index' => 'integer',
            'require_authentication' => 'boolean',
            'can_delegate' => 'boolean',
            'can_reject' => 'boolean',
            'signed_at' => 'datetime',
            'viewed_at' => 'datetime',
        ];
    }

    /**
     * Get the document that owns the signer.
     */
    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Get the user associated with this signer (if registered user).
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'email', 'email');
    }

    /**
     * Get the field values for this signer.
     */
    public function fieldValues()
    {
        return $this->hasMany(DocumentFieldValue::class, 'signer_id');
    }

    /**
     * Get the events for this signer.
     */
    public function events()
    {
        return $this->hasMany(DocumentEvent::class, 'signer_id');
    }

    /**
     * Scope a query to only include signers with a specific status.
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include pending signers.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to only include viewed signers.
     */
    public function scopeViewed($query)
    {
        return $query->where('status', 'viewed');
    }

    /**
     * Scope a query to only include signed signers.
     */
    public function scopeSigned($query)
    {
        return $query->where('status', 'signed');
    }

    /**
     * Scope a query to only include rejected signers.
     */
    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    /**
     * Scope a query to only include signers with role.
     */
    public function scopeRole($query, string $role)
    {
        return $query->where('role', $role);
    }

    /**
     * Scope a query to only include signers (not other roles).
     */
    public function scopeSigners($query)
    {
        return $query->where('role', 'signer');
    }

    /**
     * Scope a query to only include approvers.
     */
    public function scopeApprovers($query)
    {
        return $query->where('role', 'approver');
    }

    /**
     * Check if the signer has signed.
     */
    public function hasSigned(): bool
    {
        return $this->status === 'signed';
    }

    /**
     * Check if the signer has viewed the document.
     */
    public function hasViewed(): bool
    {
        return in_array($this->status, ['viewed', 'signed', 'rejected']);
    }

    /**
     * Check if the signer has rejected the document.
     */
    public function hasRejected(): bool
    {
        return $this->status === 'rejected';
    }
}
