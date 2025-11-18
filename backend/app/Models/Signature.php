<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Signature extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'user_id',
        'type',
        'signature_data',
        'initials_data',
        'font_family',
        'is_default',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    /**
     * Get the user that owns the signature.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include signatures of a specific type.
     */
    public function scopeType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to only include default signatures.
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    /**
     * Scope a query to only include drawn signatures.
     */
    public function scopeDrawn($query)
    {
        return $query->where('type', 'drawn');
    }

    /**
     * Scope a query to only include typed signatures.
     */
    public function scopeTyped($query)
    {
        return $query->where('type', 'typed');
    }

    /**
     * Scope a query to only include uploaded signatures.
     */
    public function scopeUploaded($query)
    {
        return $query->where('type', 'uploaded');
    }

    /**
     * Check if this is the default signature.
     */
    public function isDefault(): bool
    {
        return $this->is_default;
    }

    /**
     * Set this signature as the default.
     */
    public function setAsDefault(): void
    {
        // Remove default from other signatures for this user
        static::where('user_id', $this->user_id)
            ->where('id', '!=', $this->id)
            ->update(['is_default' => false]);

        // Set this as default
        $this->update(['is_default' => true]);
    }
}
