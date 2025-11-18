<?php

namespace App\Notifications;

use App\Models\Document;
use App\Models\Recipient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Reminder notification for recipients with pending signatures.
 *
 * This notification is sent to remind signers who have not yet completed
 * their signature on a document. It includes information about how long
 * the document has been pending.
 */
class SignatureReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The document awaiting signature.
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
     * Number of days the signature has been pending.
     *
     * @var int
     */
    protected int $daysPending;

    /**
     * Create a new notification instance.
     *
     * @param Document $document
     * @param Recipient $recipient
     * @param int $daysPending
     */
    public function __construct(Document $document, Recipient $recipient, int $daysPending)
    {
        $this->document = $document;
        $this->recipient = $recipient;
        $this->daysPending = $daysPending;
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

        $daysText = $this->daysPending === 1 ? '1 day' : "{$this->daysPending} days";

        return (new MailMessage)
            ->subject('Reminder: Please Sign "' . $this->document->title . '"')
            ->markdown('emails.signature-reminder', [
                'documentTitle' => $this->document->title,
                'recipientName' => $this->recipient->name,
                'senderName' => $this->document->creator->name,
                'daysPending' => $this->daysPending,
                'daysText' => $daysText,
                'signingUrl' => $signingUrl,
                'expiresAt' => $this->document->expires_at,
            ])
            ->action('Sign Document Now', $signingUrl)
            ->line("This document has been pending for {$daysText}.");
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
            'recipient_id' => $this->recipient->id,
            'recipient_name' => $this->recipient->name,
            'days_pending' => $this->daysPending,
            'sender_name' => $this->document->creator->name,
            'type' => 'signature_reminder',
        ];
    }
}
