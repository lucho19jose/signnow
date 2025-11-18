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
        'signature_id',
        'signed_at',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function field()
    {
        return $this->belongsTo(DocumentField::class);
    }

    public function signer()
    {
        return $this->belongsTo(DocumentSigner::class);
    }

    public function signature()
    {
        return $this->belongsTo(Signature::class);
    }
}
