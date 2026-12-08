<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApproveReopenRequest;
use App\Http\Requests\RejectReopenRequest;
use App\Http\Requests\SubmitReopenRequest;
use App\Models\Issue;
use App\Models\ReopenRequest;
use App\Services\ReopenService;
use Illuminate\Http\RedirectResponse;

/** Feature 12: reopen and review. Access rules live in the form requests and policies. */
class ReopenRequestController extends Controller
{
    /** Student: ask for a Resolved issue to be reopened. */
    public function store(SubmitReopenRequest $request, Issue $issue, ReopenService $reopening): RedirectResponse
    {
        $reopening->request($issue, $request->user(), $request->validated('reason'));

        return redirect()
            ->route('issues.show', $issue)
            ->with('success', 'Reopen request sent. An admin will review it.');
    }

    /** Admin: approve. The issue goes back to In Progress. */
    public function approve(ApproveReopenRequest $request, ReopenRequest $reopenRequest, ReopenService $reopening): RedirectResponse
    {
        $reopening->approve($reopenRequest, $request->user(), $request->validated('review_note'));

        return redirect()
            ->route('issues.show', $reopenRequest->issue)
            ->with('success', "Issue #{$reopenRequest->issue_id} was reopened and is back In Progress.");
    }

    /** Admin: reject. The reason is required and saved. */
    public function reject(RejectReopenRequest $request, ReopenRequest $reopenRequest, ReopenService $reopening): RedirectResponse
    {
        $reopening->reject($reopenRequest, $request->user(), $request->validated('review_note'));

        return redirect()
            ->route('issues.show', $reopenRequest->issue)
            ->with('success', 'Reopen request rejected. The reason was saved.');
    }
}