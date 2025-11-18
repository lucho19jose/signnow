<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentSigner;
use App\Models\User;
use App\Models\Notification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Send signing request email to signer
     */
    public function sendSigningRequest(DocumentSigner $signer)
    {
        try {
            $document = $signer->document;
            $owner = $document->user;

            // Create notification in database
            Notification::create([
                'user_id' => $owner->id,
                'type' => 'document_sent',
                'title' => 'Document Sent',
                'message' => "Document '{$document->title}' has been sent to {$signer->name}",
                'action_url' => "/documents/{$document->id}",
                'icon' => 'send',
                'priority' => 'normal',
            ]);

            // Send email to signer
            $this->sendEmail([
                'to' => $signer->email,
                'subject' => "Sign Document: {$document->title}",
                'template' => 'signing-request',
                'data' => [
                    'signer_name' => $signer->name,
                    'document_title' => $document->title,
                    'owner_name' => $owner->name,
                    'owner_company' => $owner->company,
                    'personal_message' => $signer->personal_message,
                    'signing_url' => $signer->signing_url,
                    'expires_at' => $document->expires_at,
                ],
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to send signing request: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send reminder to signer
     */
    public function sendSigningReminder(DocumentSigner $signer)
    {
        try {
            $document = $signer->document;
            $owner = $document->user;

            $this->sendEmail([
                'to' => $signer->email,
                'subject' => "Reminder: Sign Document - {$document->title}",
                'template' => 'signing-reminder',
                'data' => [
                    'signer_name' => $signer->name,
                    'document_title' => $document->title,
                    'owner_name' => $owner->name,
                    'signing_url' => $signer->signing_url,
                    'expires_at' => $document->expires_at,
                ],
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to send signing reminder: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send signature complete notification
     */
    public function sendSignatureCompleteNotification(DocumentSigner $signer)
    {
        try {
            $document = $signer->document;
            $owner = $document->user;

            // Notify document owner
            Notification::create([
                'user_id' => $owner->id,
                'type' => 'document_signed',
                'title' => 'Document Signed',
                'message' => "{$signer->name} has signed '{$document->title}'",
                'action_url' => "/documents/{$document->id}",
                'icon' => 'check-circle',
                'priority' => 'high',
            ]);

            $this->sendEmail([
                'to' => $owner->email,
                'subject' => "Document Signed: {$document->title}",
                'template' => 'signature-complete',
                'data' => [
                    'owner_name' => $owner->name,
                    'signer_name' => $signer->name,
                    'document_title' => $document->title,
                    'signed_at' => $signer->signed_at,
                    'document_url' => config('app.frontend_url') . "/documents/{$document->id}",
                ],
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to send signature complete notification: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send document complete notification
     */
    public function sendDocumentCompleteNotification(Document $document)
    {
        try {
            $owner = $document->user;

            // Notify owner
            Notification::create([
                'user_id' => $owner->id,
                'type' => 'document_completed',
                'title' => 'Document Completed',
                'message' => "'{$document->title}' has been signed by all signers",
                'action_url' => "/documents/{$document->id}",
                'icon' => 'check-circle',
                'priority' => 'high',
            ]);

            $this->sendEmail([
                'to' => $owner->email,
                'subject' => "Document Completed: {$document->title}",
                'template' => 'document-complete',
                'data' => [
                    'owner_name' => $owner->name,
                    'document_title' => $document->title,
                    'completed_at' => $document->completed_at,
                    'document_url' => config('app.frontend_url') . "/documents/{$document->id}",
                    'signers' => $document->signers,
                ],
            ]);

            // Notify all signers
            foreach ($document->signers as $signer) {
                $this->sendEmail([
                    'to' => $signer->email,
                    'subject' => "Document Completed: {$document->title}",
                    'template' => 'document-complete-signer',
                    'data' => [
                        'signer_name' => $signer->name,
                        'document_title' => $document->title,
                        'completed_at' => $document->completed_at,
                    ],
                ]);
            }

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to send document complete notification: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send document expired notification
     */
    public function sendDocumentExpiredNotification(Document $document)
    {
        try {
            $owner = $document->user;

            Notification::create([
                'user_id' => $owner->id,
                'type' => 'document_expired',
                'title' => 'Document Expired',
                'message' => "'{$document->title}' has expired",
                'action_url' => "/documents/{$document->id}",
                'icon' => 'alert-circle',
                'priority' => 'normal',
            ]);

            $this->sendEmail([
                'to' => $owner->email,
                'subject' => "Document Expired: {$document->title}",
                'template' => 'document-expired',
                'data' => [
                    'owner_name' => $owner->name,
                    'document_title' => $document->title,
                    'expired_at' => $document->expires_at,
                    'document_url' => config('app.frontend_url') . "/documents/{$document->id}",
                ],
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to send document expired notification: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send welcome email to new user
     */
    public function sendWelcomeEmail(User $user)
    {
        try {
            $this->sendEmail([
                'to' => $user->email,
                'subject' => 'Welcome to ' . config('app.name'),
                'template' => 'welcome',
                'data' => [
                    'user_name' => $user->name,
                    'app_name' => config('app.name'),
                    'login_url' => config('app.frontend_url') . '/login',
                ],
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to send welcome email: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Generic email sending method
     */
    protected function sendEmail(array $params)
    {
        // For now, just log the email
        // In production, this would use Mail::send() with proper templates

        Log::info('Email sent', [
            'to' => $params['to'],
            'subject' => $params['subject'],
            'template' => $params['template'],
        ]);

        // TODO: Implement actual email sending
        /*
        Mail::send("emails.{$params['template']}", $params['data'], function ($message) use ($params) {
            $message->to($params['to'])
                    ->subject($params['subject']);
        });
        */

        return true;
    }
}
