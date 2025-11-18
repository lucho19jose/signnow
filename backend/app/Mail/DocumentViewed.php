<?php

namespace App\Mail;

use App\Models\DocumentSigner;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DocumentViewed extends Mailable
{
    use Queueable, SerializesModels;

    public DocumentSigner $signer;

    /**
     * Create a new message instance.
     */
    public function __construct(DocumentSigner $signer)
    {
        $this->signer = $signer;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your document has been viewed',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.document-viewed',
            with: [
                'signerName' => $this->signer->name,
                'signerEmail' => $this->signer->email,
                'documentTitle' => $this->signer->document->title,
                'viewedAt' => $this->signer->viewed_at,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
}
