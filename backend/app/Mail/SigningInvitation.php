<?php

namespace App\Mail;

use App\Models\DocumentSigner;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SigningInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public DocumentSigner $signer;
    public string $signingUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(DocumentSigner $signer)
    {
        $this->signer = $signer;
        $this->signingUrl = $signer->getSigningUrl();
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'You have been requested to sign a document',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.signing-invitation',
            with: [
                'signerName' => $this->signer->name,
                'documentTitle' => $this->signer->document->title,
                'senderName' => $this->signer->document->creator->name,
                'signingUrl' => $this->signingUrl,
                'expiresAt' => $this->signer->token_expires_at,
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
