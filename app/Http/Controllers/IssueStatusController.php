<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateIssueStatusRequest;
use App\Models\Issue;
use App\Services\IssueStatusService;
use Illuminate\Http\RedirectResponse;

class IssueStatusController extends Controller
{
    public function update(UpdateIssueStatusRequest $request, Issue $issue, IssueStatusService $statuses): RedirectResponse
    {
        $statuses->changeStatus(
            $issue,
            $request->user(),
            $request->validated('status'),
            $request->validated('note')
        );

        return redirect()
            ->route('issues.show', $issue)
            ->with('success', "Status changed to {$issue->status}.");
    }
}
