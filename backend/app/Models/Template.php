<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Template extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'user_id',
        'name',
        'description',
        'category',
        'file_path',
        'file_size',
        'mime_type',
        'page_count',
        'thumbnail_path',
        'is_public',
        'is_active',
        'usage_count',
        'settings',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'page_count' => 'integer',
        'is_public' => 'boolean',
        'is_active' => 'boolean',
        'usage_count' => 'integer',
        'settings' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($template) {
            if (empty($template->uuid)) {
                $template->uuid = (string) Str::uuid();
            }
        });
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function fields()
    {
        return $this->hasMany(TemplateField::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('user_id', $userId)
              ->orWhere('is_public', true);
        });
    }

    // Helper Methods
    public function incrementUsage()
    {
        $this->increment('usage_count');
    }

    public function createDocumentFromTemplate($userId, $title)
    {
        $document = Document::create([
            'user_id' => $userId,
            'template_id' => $this->id,
            'title' => $title,
            'original_filename' => $this->name,
            'file_path' => $this->file_path,
            'file_size' => $this->file_size,
            'mime_type' => $this->mime_type,
            'page_count' => $this->page_count,
            'status' => 'draft',
        ]);

        $this->incrementUsage();

        return $document;
    }
}
