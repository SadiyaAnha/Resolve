<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContentReportRequest;
use App\Models\Comment;
use App\Models\Issue;
use App\Services\ModerationService;
use Illuminate\Http\RedirectResponse;

/** Features 17 and 19: the report overlay. Access and input rules live in StoreContentReportRequest. */
class ContentReportController extends Controller
{
    public function storeForIssue(StoreContentReportRequest $request, Issue $issue, ModerationService $moderation): RedirectResponse
    {
        $moderation->report($request->user(), $issue, $request->validated());

        return redirect()
            ->route('issues.discussion', $issue)
            ->with('success', 'Thank you. Your report was sent to the admins.');
    }

    public function storeForComment(StoreContentReportRequest $request, Comment $comment, ModerationService $moderation): RedirectResponse
    {
        $moderation->report($request->user(), $comment, $request->validated());

        return redirect()
            ->to(route('issues.discussion', $comment->issue_id).'#comment-'.$comment->id)
            ->with('success', 'Thank you. Your report was sent to the admins.');
    }
}