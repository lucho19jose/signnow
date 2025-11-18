<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    /**
     * Determine if the user can view the document
     */
    public function view(User $user, Document $document): bool
    {
        // User can view if they created it or are a signer
        return $document->created_by === $user->id ||
               $document->signers()->where('email', $user->email)->exists();
    }

    /**
     * Determine if the user can update the document
     */
    public function update(User $user, Document $document): bool
    {
        return $document->created_by === $user->id;
    }

    /**
     * Determine if the user can delete the document
     */
    public function delete(User $user, Document $document): bool
    {
        return $document->created_by === $user->id;
    }
}
