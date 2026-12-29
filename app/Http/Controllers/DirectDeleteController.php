<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteContentRequest;
use App\Models\Comment;
use App\Models\Issue;
use App\Services\ModerationService;
use Illuminate\Http\RedirectResponse;

/** Feature 19: an admin deletes a post or comment straight from the board or a discussion, with a reason. */
class DirectDeleteController extends Controller
{
    public function post(DeleteContentRequest $request, Issue $issue, ModerationService $moderation): RedirectResponse
    {
        $id = $issue->id;
        $moderation->deletePost($issue, $request->user(), $request->validated('reason'));

        // The discussion no longer exists, so always go back to the board.
        return redirect()
            ->route('issues.board')
            ->with('success', "Issue #{$id} was deleted. Its author was told why.");
    }

    public function comment(DeleteContentRequest $request, Comment $comment, ModerationService $moderation): RedirectResponse
    {
        $issueId = $comment->issue_id;
        $moderation->deleteComment($comment, $request->user(), $request->validated('reason'));

        return redirect()
            ->route('issues.discussion', $issueId)
            ->with('success', 'The comment was deleted. Its author was told why.');
    }
}
