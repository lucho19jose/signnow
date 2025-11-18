<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentField extends Model
{
    use HasFactory;

    const TYPE_SIGNATURE = 'signature';
    const TYPE_INITIALS = 'initials';
    const TYPE_TEXT = 'text';
    const TYPE_DATE = 'date';
    const TYPE_CHECKBOX = 'checkbox';
    const TYPE_RADIO = 'radio';
    const TYPE_DROPDOWN = 'dropdown';

    protected $fillable = [
        'document_id',
        'signer_id',
        'field_type',
        'field_name',
        'field_label',
        'page_number',
        'position_x',
        'position_y',
        'width',
        'height',
        'is_required',
        'validation_rules',
        'options',
        'default_value',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'validation_rules' => 'array',
            'options' => 'array',
            'metadata' => 'array',
            'position_x' => 'float',
            'position_y' => 'float',
            'width' => 'float',
            'height' => 'float',
        ];
    }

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
}
