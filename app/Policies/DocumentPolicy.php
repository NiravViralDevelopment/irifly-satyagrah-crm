<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

/**
 * A file can be opened by anyone who can see the record it belongs to. It can
 * be renamed or removed by managers and above, or by the person who added it.
 */
class DocumentPolicy
{
    public function view(User $user, Document $document): bool
    {
        if ($user->company_id === null || $document->company_id !== $user->company_id || ! $document->isInProjectsOf($user)) {
            return false;
        }

        if ($user->canManageLeads() || $document->uploaded_by === $user->id || $document->isGroupDocument()) {
            return true;
        }

        $record = $document->record();

        return $record !== null && $user->can('view', $record);
    }

    public function update(User $user, Document $document): bool
    {
        return $this->view($user, $document) && ($user->canManageLeads() || $document->uploaded_by === $user->id);
    }

    public function delete(User $user, Document $document): bool
    {
        return $this->update($user, $document);
    }
}
