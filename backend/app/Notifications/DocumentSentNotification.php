<?php

namespace App\Notifications;

use App\Models\Document;
use App\Models\Recipient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notification sent to signers when a document is ready for their signature.
 *
 * This notification includes the document details, sender information,
 * a personal message (if provided), and a secure signing link.
 */
class DocumentSentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The document that needs to be signed.
     *
     * @var Document
     */
    protected Document $document;

    /**
     * The recipient who needs to sign.
     *
     * @var Recipient
     */
    protected Recipient $recipient;

    /**
     * Personal message from the sender.
     *
     * @var string|null
     */
    protected ?string $message;

    /**
     * Create a new notification instance.
     *
     * @param Document $document
     * @param Recipient $recipient
     * @param string|null $message
     */
    public function __construct(Document $document, Recipient $recipient, ?string $message = null)
    {
        $this->document = $document;
        $this->recipient = $recipient;
        $this->message = $message;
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
        $signingUrl = route('signing.show', [
            'token' => $this->recipient->signing_token
        ]);

        $mail = (new MailMessage)
            ->subject('Document Ready for Signature: ' . $this->document->title)
            ->markdown('emails.document-sent', [
                'documentTitle' => $this->document->title,
                'senderName' => $this->document->creator->name,
                'recipientName' => $this->recipient->name,
                'message' => $this->message,
                'signingUrl' => $signingUrl,
                'expiresAt' => $this->document->expires_at,
            ])
            ->action('Sign Document', $signingUrl);

        return $mail;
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
            'sender_name' => $this->document->creator->name,
            'recipient_id' => $this->recipient->id,
            'recipient_name' => $this->recipient->name,
            'message' => $this->message,
            'type' => 'document_sent',
        ];
    }
}
