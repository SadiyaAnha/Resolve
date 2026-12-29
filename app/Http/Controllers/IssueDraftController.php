<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveIssueDraftRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Drafts are always looked up through the signed-in student, so nobody can reach another student's. */
class IssueDraftController extends Controller
{
    /** Updates the draft being continued, or saves a new one. */
    public function store(SaveIssueDraftRequest $request): RedirectResponse
    {
        $user = $request->user();
        $draft = $user->issueDrafts()->find($request->integer('draft_id')) ?? $user->issueDrafts()->make();

        $draft->fill($request->validated())->save();

        return redirect()->route('issues.create')->with('success', 'Draft saved.');
    }

    public function destroy(Request $request, int $draft): RedirectResponse
    {
        $request->user()->issueDrafts()->findOrFail($draft)->delete();

        return redirect()->route('issues.create')->with('success', 'Draft deleted.');
    }
}
