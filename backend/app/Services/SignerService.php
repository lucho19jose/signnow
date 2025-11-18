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

            // Send email
            Mail::to($signer->email)->send(new \App\Mail\SigningInvitation($signer));

            $signer->update([
                'sent_at' => now()
            ]);

            $document->logEvent(DocumentEvent::EVENT_SENT, null, [
                'signer_email' => $signer->email,
                'signer_name' => $signer->name
            ]);

            Log::info("Signing invitation sent", [
                'signer_email' => $signer->email,
                'document_title' => $document->title,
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

        // Send reminder email
        Mail::to($signer->email)->send(new \App\Mail\SigningReminder($signer));

        $signer->update([
            'reminder_sent_at' => now()
        ]);

        $signer->document->logEvent(DocumentEvent::EVENT_REMINDER_SENT, null, [
            'signer_email' => $signer->email
        ]);

        Log::info("Reminder sent", [
            'signer_email' => $signer->email,
            'document_title' => $signer->document->title
        ]);
    }
}
