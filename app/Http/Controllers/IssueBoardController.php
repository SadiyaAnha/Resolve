<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IssueBoardController extends Controller
{
    /** "All issues" for every role: the top 3 by priority, then every other issue, newest first. */
    public function index(Request $request): View
    {
        $user = $request->user();

        // Every issue gets a unique priority number: 1 = most votes (ties go to the earlier-submitted issue).
        // $ranks = Issue::byPriority()->pluck('id')->flip()->map(fn ($index) => $index + 1)->all();

        // $top = Issue::byPriority()->withCount('comments')->with(['student','campus','building','floor','room'])->limit(3)->get();

        // $others = Issue::withCount(['votes', 'comments'])
        //     ->with(['student','campus','building','floor','room'])
        //     ->whereNotIn('id', $top->pluck('id'))
        //     ->latest('id')
        //     ->paginate(15);

        $ranks = Issue::live()
            ->byPriority()
            ->pluck('id')
            ->flip()
            ->map(fn ($index) => $index + 1)
            ->all();

        $top = Issue::live()
            ->byPriority()
            ->withCount('comments')
            ->with(['student','campus','building','floor','room'])
            ->limit(3)
            ->get();

        $others = Issue::live()
            ->withCount(['votes', 'comments'])
            ->with(['student','campus','building','floor','room'])
            ->whereNotIn('id', $top->pluck('id'))
            ->latest('id')
            ->paginate(15);

        $myVotes = $user->isStudent()
            ? \App\Models\IssueVote::where('user_id', $user->id)->pluck('issue_id')->all()
            : [];

        return view('issues.board', compact('top', 'others', 'myVotes', 'ranks'));
    }
}
