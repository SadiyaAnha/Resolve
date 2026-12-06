<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class IssueVoteController extends Controller
{
    /** "Me too" toggle: the first press adds the student's vote, the second press takes it back. */
    public function toggle(Request $request, Issue $issue): RedirectResponse
    {
        $this->authorize('upvote', $issue);

        $user = $request->user();
        $deleted = $issue->votes()->where('user_id', $user->id)->delete();

        if (! $deleted) {
            $issue->votes()->firstOrCreate(['user_id' => $user->id]);
        }

        return back(fallback: route('issues.board'));
    }
}
