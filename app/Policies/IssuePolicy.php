<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Issue;
use App\Models\User;

class IssuePolicy
{
    public function view(User $user, Issue $issue): bool
    {
        return $user->isAdmin()
            || $issue->student_id === $user->id
            || $issue->isAssignedTo($user);
    }

    public function create(User $user): bool
    {
        return $user->isStudent();
    }

    public function assign(User $user, Issue $issue): bool
    {
        return $user->isAdmin() && $issue->canBeAssigned();
    }

    public function updateStatus(User $user, Issue $issue): bool
    {
        return $issue->isApproved() && ($user->isAdmin() || $issue->isAssignedTo($user));
    }

    /** Only an admin, and only while the issue is still waiting for a decision. */
    public function reviewApproval(User $user, Issue $issue): bool
    {
        return $user->isAdmin() && $issue->isPendingApproval();
    }

    public function submitReport(User $user, Issue $issue): bool
    {
        return $issue->canReceiveReportFrom($user);
    }

    public function verify(User $user, Issue $issue): bool
    {
        return $issue->canBeVerifiedBy($user);
    }

    public function requestReopen(User $user, Issue $issue): bool
    {
        return $issue->canRequestReopenBy($user);
    }

    public function delete(User $user, Issue $issue): bool
    {
        return $issue->canBeDeletedBy($user);
    }

    public function upvote(User $user, Issue $issue): bool
    {
        return $issue->canBeUpvotedBy($user);
    }

    public function discuss(User $user, Issue $issue): bool
    {
        return $issue->canBeDiscussedBy($user);
    }

    /** Only the person who wrote a comment can delete it. */
    public function deleteComment(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->id;
    }
}
