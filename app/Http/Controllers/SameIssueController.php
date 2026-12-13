<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Feature 3: "this is the same issue", a student backs an existing issue instead of posting a duplicate. */
class SameIssueController extends Controller
{
    /** Adds the student's vote. Pressing it twice still leaves one vote. */
    public function store(Request $request, Issue $issue): RedirectResponse
    {
        $this->authorize('upvote', $issue);

        $issue->votes()->firstOrCreate(['user_id' => $request->user()->id]);

        return redirect()
            ->route('issues.board')
            ->with('success', "Your vote was added to issue #{$issue->id}, so you do not need to report it again.");
    }
}