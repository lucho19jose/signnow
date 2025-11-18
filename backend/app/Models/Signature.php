<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Signature extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'user_id',
        'name',
        'signature_type',
        'signature_data',
        'signature_path',
        'initials_data',
        'initials_path',
        'font_family',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($signature) {
            if (empty($signature->uuid)) {
                $signature->uuid = (string) Str::uuid();
            }
        });

        // When setting as default, unset other defaults
        static::saving(function ($signature) {
            if ($signature->is_default && $signature->isDirty('is_default')) {
                static::where('user_id', $signature->user_id)
                    ->where('id', '!=', $signature->id)
                    ->update(['is_default' => false]);
            }
        });
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function fieldValues()
    {
        return $this->hasMany(DocumentFieldValue::class);
    }

    // Scopes
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    // Helper Methods
    public function isTyped()
    {
        return $this->signature_type === 'typed';
    }

    public function isDrawn()
    {
        return $this->signature_type === 'drawn';
    }

    public function isImage()
    {
        return $this->signature_type === 'image';
    }
}
