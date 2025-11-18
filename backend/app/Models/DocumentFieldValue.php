<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentFieldValue extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'field_id',
        'signer_id',
        'value',
        'signed_at',
        'ip_address',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'signed_at' => 'datetime',
        ];
    }

    /**
     * Get the field that owns the value.
     */
    public function field()
    {
        return $this->belongsTo(DocumentField::class, 'field_id');
    }

    /**
     * Get the signer who provided this value.
     */
    public function signer()
    {
        return $this->belongsTo(DocumentSigner::class, 'signer_id');
    }

    /**
     * Get the document this field value belongs to (through field).
     */
    public function document()
    {
        return $this->hasOneThrough(
            Document::class,
            DocumentField::class,
            'id',
            'id',
            'field_id',
            'document_id'
        );
    }

    /**
     * Scope a query to only include values for a specific field.
     */
    public function scopeForField($query, int $fieldId)
    {
        return $query->where('field_id', $fieldId);
    }

    /**
     * Scope a query to only include values by a specific signer.
     */
    public function scopeBySigner($query, int $signerId)
    {
        return $query->where('signer_id', $signerId);
    }
}
