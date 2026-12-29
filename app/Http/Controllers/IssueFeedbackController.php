<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class IssueFeedbackController extends Controller
{
    /** One rating per student per resolved issue. Only the reporter may add a comment. */
    public function store(Request $request, Issue $issue): RedirectResponse
    {
        $this->authorize('rate', $issue);

        $user = $request->user();
        $isReporter = $issue->student_id === $user->id;

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => $isReporter ? ['nullable', 'string', 'max:1000'] : ['prohibited'],
        ]);

        try {
            $issue->feedback()->create([
                'user_id' => $user->id,
                'rating' => $data['rating'],
                'comment' => $isReporter ? ($data['comment'] ?? null) : null,
            ]);
        } catch (UniqueConstraintViolationException) {
            return back()->with('warning', 'You have already rated this issue.');
        }

        return back()->with('success', 'Thanks for your feedback.');
    }
}
