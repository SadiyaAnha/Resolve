<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIssueRequest;
use App\Models\Issue;
use App\Models\Notification;
// use App\Models\Role;
// use App\Models\User;
use App\Services\IssueReportingService;
use App\Services\WorkloadService; /** Done by Pranto for feature 8 */
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use App\Models\IssueVote;
use App\Services\SimilarIssueFinder;

class IssueController extends Controller
{
    // public function index(Request $request): View
    // {
    //     $user = $request->user();
    //     $query = Issue::visibleTo($user)->with(['student', 'currentAssignment.staff']);

    //     // Admins see every issue ranked by priority (1 = most votes). Others see newest first.
    //     $issues = $user->isAdmin()
    //         ? $query->byPriority()->paginate(15)
    //         : $query->withCount('votes')->latest('id')->paginate(15);

    //     return view('issues.index', ['issues' => $issues, 'ranked' => $user->isAdmin()]);
    // }

    // public function create(): View
    // {
    //     return view('issues.create');
    // }

    // public function store(StoreIssueRequest $request, IssueReportingService $reporting): RedirectResponse
    // {
    //     $issue = $reporting->submit($request->user(), $request->validated());

    //     return redirect()
    //         ->route('issues.show', $issue)
    //         ->with('success', "Issue #{$issue->id} submitted.");
    // }

    // // public function show(Request $request, Issue $issue): View
    // public function show(Request $request, Issue $issue, WorkloadService $workload): View //Changed by Pranto
    // {
    //     $this->authorize('view', $issue);

    //     $user = $request->user();
    //     // $issue->load(['student', 'currentAssignment.staff', 'statusHistories.changedBy', 'resolutionReport.staff']);
    //     $issue->load(['student', 'currentAssignment.staff', 'statusHistories.changedBy', 'resolutionReport.staff', 'reopenRequests.requester', 'reopenRequests.reviewer']);
    //     $issue->loadCount('votes');

    //     return view('issues.show', [
    //         'issue' => $issue,
    //         'nextStatuses' => $issue->nextStatusesFor($user),
    //         'voted' => $user->isStudent() && $issue->hasVoteFrom($user),
    //         'priorityRank' => Issue::byPriority()->pluck('id')->search($issue->id) + 1,
    //         // 'staffMembers' => $user->isAdmin()
    //         //     ? User::withRole(Role::STAFF)->orderBy('name')->get()
    //         //     : collect(),
    //         'staffMembers' => $user->isAdmin() ? $workload->staffWithLoad($issue) : collect(),
    //     ]);
    // }



    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Issue::visibleTo($user)->with(['student', 'currentAssignment.staff']);

        // Admins see every approved issue ranked by priority (1 = most votes); pending ones are on the Approvals page.
        // Students see all of their own issues. Staff see the ones assigned to them, newest first.
        $issues = $user->isAdmin()
            ? $query->live()->byPriority()->paginate(15)
            : $query->withCount('votes')->latest('id')->paginate(15);

        return view('issues.index', ['issues' => $issues, 'ranked' => $user->isAdmin()]);
    }

    public function create(Request $request, SimilarIssueFinder $similar): View
    {
        // Feature 3: after a post that looked like existing issues, the form comes back with them listed.
        $matches = $request->session()->has('check_similar')
            ? $similar->find((string) old('title'), (string) old('description'), old('category_text'))
            : collect();

        $myVotes = $matches->isEmpty()
            ? []
            : IssueVote::where('user_id', $request->user()->id)->pluck('issue_id')->all();

        return view('issues.create', ['similar' => $matches, 'myVotes' => $myVotes]);
    }

    public function store(StoreIssueRequest $request, IssueReportingService $reporting, SimilarIssueFinder $similar): RedirectResponse
    {
        $data = $request->validated();

        // Feature 3: look for similar open issues first. "Submit anyway" sends not_a_duplicate to skip this.
        if (! $request->boolean('not_a_duplicate')) {
            $matches = $similar->find($data['title'], $data['description'], $data['category_text'] ?? null);

            if ($matches->isNotEmpty()) {
                return redirect()->route('issues.create')->withInput()->with('check_similar', true);
            }
        }

        $issue = $reporting->submit($request->user(), $data);

        return redirect()
            ->route('issues.show', $issue)
            ->with('success', "Issue #{$issue->id} submitted. It will join the board once an admin approves it.");
    }

    public function show(Request $request, Issue $issue, WorkloadService $workload, SimilarIssueFinder $similar): View
    {
        $this->authorize('view', $issue);

        $user = $request->user();
        $issue->load(['student', 'currentAssignment.staff', 'statusHistories.changedBy', 'resolutionReport.staff', 'reopenRequests.requester', 'reopenRequests.reviewer', 'reviewer']);
        $issue->loadCount('votes');

        return view('issues.show', [
            'issue' => $issue,
            'nextStatuses' => $issue->nextStatusesFor($user),
            'voted' => $user->isStudent() && $issue->hasVoteFrom($user),
            'priorityRank' => $issue->isApproved() && ! $issue->isHidden()
                ? Issue::live()->byPriority()->pluck('id')->search($issue->id) + 1
                : null,
            'staffMembers' => $user->isAdmin() ? $workload->staffWithLoad($issue) : collect(),
            // Feature 3: the admin's "possibly similar" list, only while the issue waits for approval.
            'similarIssues' => $user->isAdmin() && $issue->isPendingApproval()
                ? $similar->find($issue->title, $issue->description, $issue->category_text, includeResolved: true, includeUnapproved: true, exceptId: $issue->id)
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
