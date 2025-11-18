<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentField extends Model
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
        'signer_id',
        'type',
        'label',
        'page_number',
        'x_position',
        'y_position',
        'width',
        'height',
        'is_required',
        'default_value',
        'validation_rules',
        'order_index',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page_number' => 'integer',
            'x_position' => 'decimal:2',
            'y_position' => 'decimal:2',
            'width' => 'decimal:2',
            'height' => 'decimal:2',
            'is_required' => 'boolean',
            'validation_rules' => 'array',
            'order_index' => 'integer',
        ];
    }

    /**
     * Get the document that owns the field.
     */
    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Get the signer assigned to this field.
     */
    public function signer()
    {
        return $this->belongsTo(DocumentSigner::class, 'signer_id');
    }

    /**
     * Get the field values for this field.
     */
    public function fieldValues()
    {
        return $this->hasMany(DocumentFieldValue::class, 'field_id');
    }

    /**
     * Scope a query to only include fields of a specific type.
     */
    public function scopeType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to only include required fields.
     */
    public function scopeRequired($query)
    {
        return $query->where('is_required', true);
    }

    /**
     * Scope a query to only include optional fields.
     */
    public function scopeOptional($query)
    {
        return $query->where('is_required', false);
    }

    /**
     * Scope a query to only include signature fields.
     */
    public function scopeSignatures($query)
    {
        return $query->where('type', 'signature');
    }

    /**
     * Scope a query to only include fields on a specific page.
     */
    public function scopeOnPage($query, int $pageNumber)
    {
        return $query->where('page_number', $pageNumber);
    }

    /**
     * Scope a query to only include fields assigned to a specific signer.
     */
    public function scopeForSigner($query, int $signerId)
    {
        return $query->where('signer_id', $signerId);
    }

    /**
     * Check if the field is required.
     */
    public function isRequired(): bool
    {
        return $this->is_required;
    }

    /**
     * Check if the field is a signature field.
     */
    public function isSignature(): bool
    {
        return $this->type === 'signature';
    }
}
