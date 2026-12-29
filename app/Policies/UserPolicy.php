<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /** Only the person themselves and admins see the private numbers. */
    public function viewPrivateStats(User $viewer, User $user): bool
    {
        return $viewer->isAdmin() || $viewer->id === $user->id;
    }
}