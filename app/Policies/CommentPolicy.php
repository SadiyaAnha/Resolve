<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\User;

class CommentPolicy
{
    /** Students and staff can report a comment once, never their own. */
    public function report(User $user, Comment $comment): bool
    {
        return $comment->canBeReportedBy($user)
            && ! ContentReport::about($comment)->where('reporter_id', $user->id)->exists();
    }

    /** Feature 19: admins delete any comment directly. */
    public function directDelete(User $user, Comment $comment): bool
    {
        return $user->isAdmin();
    }
}