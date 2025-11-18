<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Signature extends Model
{
    use HasFactory;

    const TYPE_TYPED = 'typed';
    const TYPE_DRAWN = 'drawn';
    const TYPE_UPLOADED = 'uploaded';

    protected $fillable = [
        'document_id',
        'signer_id',
        'user_id',
        'signature_type',
        'signature_data',
        'signature_image_url',
        'signed_at',
        'ip_address',
        'user_agent',
        'geolocation',
        'certificate_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'signed_at' => 'datetime',
            'geolocation' => 'array',
            'metadata' => 'array',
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

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
