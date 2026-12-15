<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Issue;
use App\Services\ModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Feature 17: the red Report button. Students and staff report a post or a comment. */
class ContentReportController extends Controller
{
    public function storeForIssue(Request $request, Issue $issue, ModerationService $moderation): RedirectResponse
    {
        $this->authorize('report', $issue);

        $moderation->report($request->user(), $issue);

        return redirect()
            ->route('issues.discussion', $issue)
            ->with('success', 'Thank you. Your report was sent to the admins.');
    }

    public function storeForComment(Request $request, Comment $comment, ModerationService $moderation): RedirectResponse
    {
        $this->authorize('report', $comment);

        $moderation->report($request->user(), $comment);

        return redirect()
            ->to(route('issues.discussion', $comment->issue_id).'#comment-'.$comment->id)
            ->with('success', 'Thank you. Your report was sent to the admins.');
    }
}