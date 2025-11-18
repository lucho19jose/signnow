<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentField extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_id',
        'signer_id',
        'field_type',
        'field_name',
        'placeholder',
        'required',
        'page_number',
        'x_position',
        'y_position',
        'width',
        'height',
        'font_size',
        'font_family',
        'validation_rules',
        'options',
        'default_value',
        'order_index',
    ];

    protected $casts = [
        'required' => 'boolean',
        'page_number' => 'integer',
        'x_position' => 'float',
        'y_position' => 'float',
        'width' => 'float',
        'height' => 'float',
        'font_size' => 'integer',
        'validation_rules' => 'array',
        'options' => 'array',
        'order_index' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function signer()
    {
        return $this->belongsTo(DocumentSigner::class, 'signer_id');
    }

    public function value()
    {
        return $this->hasOne(DocumentFieldValue::class, 'field_id');
    }

    // Scopes
    public function scopeForSigner($query, $signerId)
    {
        return $query->where('signer_id', $signerId);
    }

    public function scopeRequired($query)
    {
        return $query->where('required', true);
    }

    public function scopeByPage($query, $pageNumber)
    {
        return $query->where('page_number', $pageNumber);
    }

    // Helper Methods
    public function isSignature()
    {
        return in_array($this->field_type, ['signature', 'initials']);
    }

    public function isText()
    {
        return in_array($this->field_type, ['text', 'textarea', 'email', 'number']);
    }

    public function hasValue()
    {
        return $this->value()->exists();
    }
}
