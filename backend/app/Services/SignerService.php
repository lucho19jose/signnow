<?php

namespace App\Services;

use App\Models\DocumentSigner;
use App\Models\DocumentEvent;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SignerService
{
    /**
     * Send signing invitation email
     */
    public function sendSigningInvitation(DocumentSigner $signer): void
    {
        try {
            $document = $signer->document;
            $signingUrl = $signer->getSigningUrl();

            // TODO: Send actual email
            // For now, just log
            Log::info("Signing invitation sent", [
                'signer_email' => $signer->email,
                'document_title' => $document->title,
                'signing_url' => $signingUrl
            ]);

            $signer->update([
                'sent_at' => now()
            ]);

            $document->logEvent(DocumentEvent::EVENT_SENT, null, [
                'signer_email' => $signer->email,
                'signer_name' => $signer->name
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to send signing invitation", [
                'signer_id' => $signer->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Send reminder to signer
     */
    public function sendReminder(DocumentSigner $signer): void
    {
        if ($signer->isCompleted()) {
            return;
        }

        // TODO: Send reminder email
        Log::info("Reminder sent", [
            'signer_email' => $signer->email,
            'document_title' => $signer->document->title
        ]);

        $signer->update([
            'reminder_sent_at' => now()
        ]);

        $signer->document->logEvent(DocumentEvent::EVENT_REMINDER_SENT, null, [
            'signer_email' => $signer->email
        ]);
    }
}
