<?php

namespace App\Notifications;

use App\Models\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notification sent when all signers have completed signing a document.
 *
 * This notification is sent to the document owner and optionally to all
 * signers, informing them that the document is fully executed and providing
 * a download link.
 */
class DocumentCompletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The completed document.
     *
     * @var Document
     */
    protected Document $document;

    /**
     * Create a new notification instance.
     *
     * @param Document $document
     */
    public function __construct(Document $document)
    {
        $this->document = $document;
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
        $downloadUrl = route('documents.download', $this->document->id);

        return (new MailMessage)
            ->subject('Document Completed: ' . $this->document->title)
            ->markdown('emails.document-completed', [
                'documentTitle' => $this->document->title,
                'completedAt' => $this->document->completed_at,
                'documentUrl' => $documentUrl,
                'downloadUrl' => $downloadUrl,
                'totalSigners' => $this->document->recipients()->count(),
            ])
            ->action('Download Document', $downloadUrl)
            ->line('All signers have completed signing this document.');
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
            'completed_at' => $this->document->completed_at?->toISOString(),
            'total_signers' => $this->document->recipients()->count(),
            'type' => 'document_completed',
        ];
    }
}
