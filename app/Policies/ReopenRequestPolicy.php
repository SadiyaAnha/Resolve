<?php

namespace App\Policies;

use App\Models\Issue;
use App\Models\ReopenRequest;
use App\Models\User;

class ReopenRequestPolicy
{
    /** Only an admin, only while the request is still pending and the issue is still Resolved. */
    public function review(User $user, ReopenRequest $reopenRequest): bool
    {
        return $user->isAdmin()
            && $reopenRequest->isPending()
            && $reopenRequest->issue->status === Issue::STATUS_RESOLVED;
    }
}