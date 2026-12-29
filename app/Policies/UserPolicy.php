<?php

namespace App\Policies;

use App\Models\DirectMessage;
use App\Models\User;

class UserPolicy
{
    /** Only the person themselves and admins see the private numbers. */
    public function viewPrivateStats(User $viewer, User $user): bool
    {
        return $viewer->isAdmin() || $viewer->id === $user->id;
    }

    /**
     * Feature 22: a student may write to any other student or staff member.
     * Staff may only answer someone they already have a conversation with. Admins take no part.
     */
    public function message(User $sender, User $recipient): bool
    {
        if ($sender->id === $recipient->id || $sender->isAdmin() || $recipient->isAdmin()) {
            return false;
        }

        return $sender->isStudent() || DirectMessage::between($sender, $recipient)->exists();
    }
}