<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignStaffRequest;
use App\Models\Issue;
use App\Models\User;
use App\Services\IssueAssignmentService;
use Illuminate\Http\RedirectResponse;

class StaffAssignmentController extends Controller
{
    public function store(AssignStaffRequest $request, Issue $issue, IssueAssignmentService $assignments): RedirectResponse
    {
        $staff = User::findOrFail($request->validated('staff_id'));

        $assignments->assign($issue, $staff, $request->user());

        return redirect()
            ->route('issues.show', $issue)
            ->with('success', "Issue assigned to {$staff->name}.");
    }
}
