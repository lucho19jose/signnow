<?php

namespace App\Notifications;

use App\Models\Document;
use App\Models\Recipient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notification sent to document owner when a signer completes their signature.
 *
 * This notification informs the document creator that one of the recipients
 * has successfully signed the document.
 */
class DocumentSignedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The document that was signed.
     *
     * @var Document
     */
    protected Document $document;

    /**
     * The recipient who signed the document.
     *
     * @var Recipient
     */
    protected Recipient $signer;

    /**
     * Create a new notification instance.
     *
     * @param Document $document
     * @param Recipient $signer
     */
    public function __construct(Document $document, Recipient $signer)
    {
        $this->document = $document;
        $this->signer = $signer;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param mixed $notifiable
     * @return MailMessage
     */
    public function toMail($notifiable): MailMessage
    {
        $documentUrl = route('documents.show', $this->document->id);

        return (new MailMessage)
            ->subject('Document Signed: ' . $this->document->title)
            ->markdown('emails.document-signed', [
                'documentTitle' => $this->document->title,
                'signerName' => $this->signer->name,
                'signerEmail' => $this->signer->email,
                'signedAt' => $this->signer->signed_at,
                'documentUrl' => $documentUrl,
                'remainingSigners' => $this->document->recipients()
                    ->whereNull('signed_at')
                    ->count(),
            ])
            ->action('View Document', $documentUrl);
    }

    /**
     * Get the array representation of the notification.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function toArray($notifiable): array
    {
        return [
            'document_id' => $this->document->id,
            'document_title' => $this->document->title,
            'signer_name' => $this->signer->name,
            'signer_email' => $this->signer->email,
            'signed_at' => $this->signer->signed_at?->toISOString(),
            'type' => 'document_signed',
        ];
    }
}
