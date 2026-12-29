<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IssueBoardController extends Controller
{
    /** "All issues" for every role: the top 3 open issues by priority, every other open issue newest first, then resolved issues. */
    public function index(Request $request): View
    {
        $user = $request->user();

        // Every issue gets a unique priority number: 1 = most votes (ties go to the earlier-submitted issue).
        $open = fn () => Issue::live()->where('status', '!=', Issue::STATUS_RESOLVED);

        $ranks = $open()->byPriority()->pluck('id')->flip()->map(fn ($index) => $index + 1)->all();

        $top = $open()->byPriority()->withCount('comments')->with(['student','campus','building','floor','room'])->limit(3)->get();

        $others = $open()->withCount(['votes', 'comments'])
            ->with(['student','campus','building','floor','room'])
            ->whereNotIn('id', $top->pluck('id'))
            ->latest('id')
            ->paginate(15, ['*'], 'page');

        // Resolved issues: most recently resolved first. No voting or discussion, only feedback.
        $resolved = Issue::live()->where('status', Issue::STATUS_RESOLVED)
            ->with(['student', 'feedback.user'])
            ->latest('updated_at')
            ->latest('id')
            ->paginate(10, ['*'], 'resolved_page');

        $departments = Issue::departmentRatings();

        $myVotes = $user->isStudent()
            ? \App\Models\IssueVote::where('user_id', $user->id)->pluck('issue_id')->all()
            : [];

        return view('issues.board', compact('top', 'others', 'myVotes', 'ranks', 'resolved', 'departments'));
    }
}
