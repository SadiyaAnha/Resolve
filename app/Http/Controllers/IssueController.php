<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIssueRequest;
use App\Models\Issue;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use App\Services\IssueReportingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class IssueController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Issue::visibleTo($user)->with(['student', 'currentAssignment.staff']);

        // Admins see every issue ranked by priority (1 = most votes). Others see newest first.
        $issues = $user->isAdmin()
            ? $query->byPriority()->paginate(15)
            : $query->withCount('votes')->latest('id')->paginate(15);

        // Students: their resolved issues, where they can rate the fix and leave a comment.
        $resolved = $user->isStudent()
            ? Issue::where('student_id', $user->id)
                ->where('status', Issue::STATUS_RESOLVED)
                ->with(['student', 'feedback.user'])
                ->latest('updated_at')
                ->get()
            : collect();

        return view('issues.index', ['issues' => $issues, 'ranked' => $user->isAdmin(), 'resolved' => $resolved]);
    }

    /** The report form, filled in from a draft when ?draft= names one of the student's own. */
    public function create(Request $request): View
    {
        $user = $request->user();

        return view('issues.create', [
            'draft' => $request->filled('draft')
                ? $user->issueDrafts()->findOrFail($request->integer('draft'))
                : null,
            'drafts' => $user->issueDrafts()->latest('updated_at')->latest('id')->get(),
        ]);
    }

    public function store(StoreIssueRequest $request, IssueReportingService $reporting): RedirectResponse
    {
        $issue = $reporting->submit($request->user(), $request->validated(), $request->integer('draft_id'));

        return redirect()
            ->route('issues.show', $issue)
            ->with('success', "Issue #{$issue->id} submitted.");
    }

    public function show(Request $request, Issue $issue): View
    {
        $this->authorize('view', $issue);

        $user = $request->user();
        $issue->load(['student', 'currentAssignment.staff', 'statusHistories.changedBy', 'resolutionReport.staff', 'feedback.user']);
        $issue->loadCount('votes');

        return view('issues.show', [
            'issue' => $issue,
            'nextStatuses' => $issue->nextStatusesFor($user),
            'voted' => $user->isStudent() && $issue->hasVoteFrom($user),
            'priorityRank' => Issue::byPriority()->pluck('id')->search($issue->id) + 1,
            'staffMembers' => $user->isAdmin()
                ? User::withRole(Role::STAFF)->orderBy('name')->get()
                : collect(),
        ]);
    }

    /** Admin only, resolved issues only. Removes the issue and everything linked to it. */
    public function destroy(Issue $issue): RedirectResponse
    {
        $this->authorize('delete', $issue);

        $id = $issue->id;
        $evidence = $issue->resolutionReport?->evidence_path;

        DB::transaction(function () use ($issue) {
            // Notifications only null their link on delete, so remove them explicitly.
            Notification::where('issue_id', $issue->id)->delete();
            // Status history, assignments and the report are removed by cascading foreign keys.
            $issue->delete();
        });

        if ($evidence) {
            Storage::disk('local')->delete($evidence);
        }

        return redirect()->route('issues.index')->with('success', "Issue #{$id} was deleted.");
    }
}
