<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentFieldValue extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_id',
        'field_id',
        'signer_id',
        'value',
        'signed_at',
        'ip_address',
        'user_agent',
        'geolocation',
    ];

    protected function casts(): array
    {
        return [
            'signed_at' => 'datetime',
            'geolocation' => 'array',
        ];
    }

    // Relationships
    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function field()
    {
        return $this->belongsTo(DocumentField::class, 'field_id');
    }

    public function signer()
    {
        return $this->belongsTo(DocumentSigner::class, 'signer_id');
    }
}
