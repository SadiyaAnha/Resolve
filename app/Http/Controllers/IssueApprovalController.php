<?php

namespace App\Http\Controllers;

use App\Http\Requests\RejectIssueRequest;
use App\Models\Issue;
use App\Services\IssueApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Feature 3: the admin's approval queue and decisions. */
class IssueApprovalController extends Controller
{
    /** Issues waiting for approval (oldest first), or the rejected ones. */
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'rejected' ? 'rejected' : 'pending';

        $issues = Issue::with('student')
            ->when(
                $tab === 'rejected',
                fn ($query) => $query->rejectedByAdmin()->latest('reviewed_at'),
                fn ($query) => $query->pendingApproval()->oldest('id')
            )
            ->paginate(15)
            ->withQueryString();

        return view('approval.index', [
            'issues' => $issues,
            'tab' => $tab,
            'pendingCount' => Issue::pendingApproval()->count(),
            'rejectedCount' => Issue::rejectedByAdmin()->count(),
        ]);
    }

    public function approve(Issue $issue, IssueApprovalService $approvals): RedirectResponse
    {
        $this->authorize('reviewApproval', $issue);

        $approvals->approve($issue, request()->user());

        return redirect()
            ->route('approvals.index')
            ->with('success', "Issue #{$issue->id} approved. It is now on the board and ready to be assigned.");
    }

    public function reject(RejectIssueRequest $request, Issue $issue, IssueApprovalService $approvals): RedirectResponse
    {
        $approvals->reject($issue, $request->user(), $request->validated('review_note'));

        return redirect()
            ->route('approvals.index')
            ->with('success', "Issue #{$issue->id} was rejected. The reporter can see your reason.");
    }
}